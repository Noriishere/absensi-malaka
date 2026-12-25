<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Setting;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Carbon;

class AttendanceCodeService
{
    public const SLOT_SECONDS = 30;

    /**
     * Unambiguous 32-character alphabet (omits 0, O, 1, I, L) for easy reading on a projector.
     */
    private const ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    public function slotSeconds(): int
    {
        return Setting::qrRotationSeconds();
    }

    public function currentSlot(?Carbon $at = null): int
    {
        return intdiv(($at ?? now())->timestamp, $this->slotSeconds());
    }

    public function secondsRemaining(?Carbon $at = null): int
    {
        $slotSeconds = $this->slotSeconds();
        $elapsed = ($at ?? now())->timestamp % $slotSeconds;

        return $slotSeconds - $elapsed;
    }

    /**
     * Derive a 6-character code from the event secret and a 30-second time slot.
     */
    public function codeForSlot(Event $event, int $slot): string
    {
        $hmac = hash_hmac('sha256', "{$event->public_id}:{$slot}", $event->code_secret, true);
        $alphabetLength = strlen(self::ALPHABET);
        $code = '';

        for ($i = 0; $i < 6; $i++) {
            $byte = ord($hmac[$i]);
            $code .= self::ALPHABET[$byte % $alphabetLength];
        }

        return $code;
    }

    public function currentCode(Event $event, ?Carbon $at = null): string
    {
        return $this->codeForSlot($event, $this->currentSlot($at));
    }

    /**
     * Constant-time verification accepting the current slot and one previous slot (~30s grace window).
     */
    public function verifyCode(Event $event, string $inputCode, ?Carbon $at = null): bool
    {
        $normalized = strtoupper(preg_replace('/\s+/', '', trim($inputCode)) ?? '');

        if (strlen($normalized) !== 6) {
            return false;
        }

        $slot = $this->currentSlot($at);
        $currentMatch = hash_equals($this->codeForSlot($event, $slot), $normalized);
        $previousMatch = hash_equals($this->codeForSlot($event, $slot - 1), $normalized);

        return $currentMatch || $previousMatch;
    }

    public function qrPayload(Event $event, ?Carbon $at = null): string
    {
        return $this->qrPayloadForSlot($event, $this->currentSlot($at));
    }

    public function qrPayloadForSlot(Event $event, int $slot): string
    {
        return 'MALAKA:'.$event->public_id.':'.$this->codeForSlot($event, $slot);
    }

    /**
     * Parse a scanned QR payload into its event public_id and 6-character code.
     *
     * @return array{public_id: string, code: string}|null
     */
    public function parseQrPayload(string $raw): ?array
    {
        $trimmed = trim($raw);
        $parts = explode(':', $trimmed);

        if (count($parts) !== 3 || $parts[0] !== 'MALAKA' || $parts[1] === '' || $parts[2] === '') {
            return null;
        }

        return [
            'public_id' => $parts[1],
            'code' => strtoupper($parts[2]),
        ];
    }

    /**
     * Render the current QR code as an inline SVG string.
     */
    public function qrSvg(Event $event, ?Carbon $at = null): string
    {
        return $this->qrSvgForSlot($event, $this->currentSlot($at));
    }

    /**
     * Render the QR code for a specific 30-second slot so QR, code, and countdown stay atomic.
     */
    public function qrSvgForSlot(Event $event, int $slot): string
    {
        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => false,
            'addQuietzone' => true,
            'quietzoneSize' => 2,
            'drawLightModules' => false,
            'svgUseFillAttributes' => true,
        ]);

        return (new QRCode($options))->render($this->qrPayloadForSlot($event, $slot));
    }
}
