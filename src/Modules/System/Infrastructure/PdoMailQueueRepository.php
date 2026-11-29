<?php

declare(strict_types=1);

namespace App\Modules\System\Infrastructure;

use App\Contracts\Config\ConfigInterface;
use App\Contracts\System\JsonHelperInterface;
use App\Contracts\Utils\ClockInterface;
use App\Modules\System\Domain\MailJob;
use App\Modules\System\Domain\MailQueueRepositoryInterface;
use App\SharedKernel\Infrastructure\Storage\DynamicSqlTrait;
use App\SharedKernel\Infrastructure\Storage\EntityHydratorTrait;
use Override;
use PDO;
use Throwable;

final readonly class PdoMailQueueRepository implements MailQueueRepositoryInterface
{
    use DynamicSqlTrait;
    use EntityHydratorTrait;

    public function __construct(
        private PDO $pdo,
        private ConfigInterface $config,
        private JsonHelperInterface $jsonHelper,
        private ClockInterface $clock,
    ) {
    }

    private function getTableName(): string
    {
        $storageCfg = $this->config->getArray('storage_config');
        $mailQueueCfg = \is_array($storageCfg['mail_queue'] ?? null) ? $storageCfg['mail_queue'] : [];

        return (string) ($mailQueueCfg['table'] ?? 'mail_queue');
    }

    #[Override]
    public function enqueue(MailJob $job): void
    {
        $table = $this->getTableName();
        $data = $this->extractEntity($job, [
            'template' => $job->template->value,
        ]);
        $this->executeUpsert($table, $data, ['id']);
    }

    /**
     * @param string[] $allowedTemplates
     */
    #[Override]
    public function processBatch(int $limit, callable $processor, array $allowedTemplates = []): int
    {
        $sentCount = 0;
        $stmtLock = $this->pdo->query("SELECT GET_LOCK('kga_mail_queue', 2)");
        $lockAcquired = $stmtLock !== false ? $stmtLock->fetchColumn() : false;

        if (\in_array($lockAcquired, [false, 0, '0'], true)) {
            return 0;
        }

        $templateFilterSql = '';
        $params = [];

        if ($allowedTemplates !== []) {
            $inQuery = \implode(',', \array_fill(0, \count($allowedTemplates), '?'));
            $templateFilterSql = " AND template IN ($inQuery)";
            $params = $allowedTemplates;
        }

        try {
            $table = $this->getTableName();

            $updateSql = 'UPDATE `' . $table . '` SET attempts = attempts + 100 ' .
                "WHERE attempts < 3 {$templateFilterSql} " .
                "ORDER BY priority DESC, created_at ASC LIMIT {$limit}";

            $stmtUpdate = $this->pdo->prepare($updateSql);
            $stmtUpdate->execute($params);

            $selectSql = 'SELECT * FROM `' . $table . '` ' .
                "WHERE attempts >= 100 {$templateFilterSql} " .
                'ORDER BY priority DESC, created_at ASC';

            $stmtSelect = $this->pdo->prepare($selectSql);
            $stmtSelect->execute($params);

            $items = $stmtSelect->fetchAll(PDO::FETCH_ASSOC);
            if (!\is_array($items)) {
                return 0;
            }

            foreach ($items as $item) {
                if (!\is_array($item)) {
                    continue;
                }

                /** @var array<string, mixed> $validItem */
                $validItem = $item;
                if (!$this->processSingleMailJob($validItem, $processor)) {
                    continue;
                }

                ++$sentCount;
            }
        } finally {
            $this->pdo->query("SELECT RELEASE_LOCK('kga_mail_queue')");
        }

        return $sentCount;
    }

    /**
     * @param array<string, mixed> $item
     */
    private function processSingleMailJob(array $item, callable $processor): bool
    {
        $recipient = \is_string($item['recipient'] ?? null) ? $item['recipient'] : '';
        $replyTo = \is_string($item['reply_to'] ?? null) ? $item['reply_to'] : null;
        $subject = \is_string($item['subject'] ?? null) ? $item['subject'] : '';
        $template = \is_string($item['template'] ?? null) ? $item['template'] : '';
        $dataStr = \is_string($item['data'] ?? null) ? $item['data'] : '{}';

        $rawId = $item['id'] ?? '';
        $idStr = \is_string($rawId) ? $rawId : (\is_numeric($rawId) ? (string) $rawId : '');

        $rawAttempts = $item['attempts'] ?? 0;
        $attempts = \is_numeric($rawAttempts) ? (int) $rawAttempts : 0;

        try {
            $processor($recipient, $subject, $template, $this->jsonHelper->decode($dataStr), $replyTo);
            $this->delete($idStr);

            return true;
        } catch (Throwable $throwable) {
            $rootPath = \rtrim($this->config->getString('root_path', ''), '/\\');
            $logPath = $rootPath . '/logs/mail_queue_errors.log';
            $logMsg = '[' . $this->clock->now()->format('d-M-Y H:i:s e') . "] MailQueue Error [ID {$idStr}]: " . $throwable->getMessage() . "\n";
            @\file_put_contents($logPath, $logMsg, \FILE_APPEND | \LOCK_EX);

            $origAttempts = $attempts - 100 + 1;

            if ($origAttempts >= 3) {
                $this->delete($idStr);

                return false;
            }

            $table = $this->getTableName();
            $this->pdo->prepare('UPDATE `' . $table . '` SET attempts = ? WHERE id = ?')
                ->execute([$origAttempts, $idStr]);

            return false;
        }
    }

    public function delete(string $id): void
    {
        $table = $this->getTableName();
        $this->pdo->prepare('DELETE FROM `' . $table . '` WHERE id = ?')->execute([$id]);
    }
}
