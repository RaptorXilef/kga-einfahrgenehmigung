import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { countLeadingZeroBits, solveProofOfWork } from '../../assets/ui/pow-solver.ts';

describe('pow-solver WebCrypto SHA-256 verification', () => {
  it('counts leading zero bits accurately across byte boundaries', () => {
    assert.equal(countLeadingZeroBits(new Uint8Array([0x80, 0x00])), 0);
    assert.equal(countLeadingZeroBits(new Uint8Array([0x40, 0x00])), 1);
    assert.equal(countLeadingZeroBits(new Uint8Array([0x01, 0xff])), 7);
    assert.equal(countLeadingZeroBits(new Uint8Array([0x00, 0x80])), 8);
    assert.equal(countLeadingZeroBits(new Uint8Array([0x00, 0x0f])), 12);
    assert.equal(countLeadingZeroBits(new Uint8Array([0x00, 0x00, 0xff])), 16);
  });

  it('solves a SHA-256 challenge meeting the required leading zero bits', async () => {
    const salt = '0123456789abcdef0123456789abcdef';
    const difficulty = 8;
    const nonce = await solveProofOfWork(salt, difficulty);

    const data = new TextEncoder().encode(`${salt}:${nonce}`);
    const digest = new Uint8Array(await globalThis.crypto.subtle.digest('SHA-256', data));
    assert.ok(countLeadingZeroBits(digest) >= difficulty);
  });

  it('rejects out-of-range difficulty bounds', async () => {
    await assert.rejects(() => solveProofOfWork('abc', 0), RangeError);
    await assert.rejects(() => solveProofOfWork('abc', 25), RangeError);
  });
});
