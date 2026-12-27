<?php

declare(strict_types=1);

namespace App\Core\Translation\Jobs;

use App\Core\Translation\Actions\TranslateEntry;
use App\Core\Translation\Enums\TranslationError;
use App\Core\Translation\Enums\TranslationStatus;
use App\Core\Translation\Exceptions\TranslationFailed;
use App\Core\Translation\Models\TranslationState;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * One automatic translation. The queue worker of shared hosting lives under a minute, so a long
 * entry is done in several short runs: each starts no request after WORK_SECONDS, and queues the
 * next one. Finished texts are remembered between them (TextTranslator).
 */
final class TranslateEntryJob implements ShouldQueue
{
    use Queueable;

    private const WORK_SECONDS = 25;

    private const MAX_ROUNDS = 40;

    private const MAX_FAILURES = 3;

    /** Failures of the service are handled here; the queue itself never repeats a run. */
    public int $tries = 1;

    /** Below the queue's retry_after (90 seconds): a request started in time may take 45. */
    public int $timeout = 80;

    public function __construct(
        private readonly int $stateId,
        private readonly string $run,
        private readonly int $round = 1,
        private readonly int $failures = 0,
    ) {}

    public function handle(TranslateEntry $translate): void
    {
        $state = $this->state();
        if ($state === null) {
            return;
        }
        $state->moveTo(TranslationStatus::Running);

        try {
            if ($translate->handle($state, microtime(true) + self::WORK_SECONDS)) {
                return;
            }
            if ($this->round >= self::MAX_ROUNDS) {
                throw new TranslationFailed(TranslationError::Unavailable);
            }
            self::dispatch($this->stateId, $this->run, $this->round + 1);
        } catch (TranslationFailed $e) {
            if ($e->error->isTemporary() && $this->failures + 1 < self::MAX_FAILURES) {
                self::dispatch($this->stateId, $this->run, $this->round + 1, $this->failures + 1)->delay(60 * ($this->failures + 1));

                return;
            }
            $state->moveTo(TranslationStatus::Failed, $e->error);
        }
    }

    /** Anything else that went wrong, a run that was cut off included. */
    public function failed(?Throwable $e): void
    {
        $this->state()?->moveTo(TranslationStatus::Failed, TranslationError::Unavailable);
    }

    /** Null when the translation was deleted or a newer request took over. */
    private function state(): ?TranslationState
    {
        return TranslationState::query()->whereKey($this->stateId)->where('run', $this->run)
            ->whereIn('status', [TranslationStatus::Queued->value, TranslationStatus::Running->value])
            ->first();
    }
}
