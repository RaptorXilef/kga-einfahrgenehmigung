<?php

declare(strict_types=1);

namespace App\Modules\Permit\Application\UseCases\GetDateInfo;

use App\Application\Attribute\Route;
use App\Application\Contracts\ResponseInterface;
use App\Application\Contracts\ViewActionInterface;
use App\Application\Http\ServerRequest;
use App\Application\Response\JsonResponse;
use App\Contracts\Utils\ClockInterface;
use App\Modules\Permit\Application\Services\HolidayService;
use Override;
use Throwable;

#[Route('POST', '/api/get_date_info')]
final readonly class GetDateInfoAction implements ViewActionInterface
{
    public function __construct(
        private HolidayService $holidayService,
        private ClockInterface $clock,
    ) {
    }

    #[Override]
    public function execute(ServerRequest $request): ResponseInterface
    {
        try {
            $dto = ApiDateInfoRequest::fromArray($request->input, $this->clock);

            $holidays = $this->holidayService->getHolidaysInRange($dto->von, $dto->bis);
            $openingData = $this->holidayService->getOpeningHoursDataForDateRange($dto->von, $dto->bis);

            return JsonResponse::success([
                'openingData' => $openingData,
                'holidays' => $holidays,
            ]);
        } catch (Throwable $throwable) {
            return JsonResponse::error($throwable->getMessage());
        }
    }
}
