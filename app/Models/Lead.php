<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'counselor_id', 'name', 'contact', 'email', 'source', 'status',
    'desired_program', 'country', 'budget', 'last_qualification', 'cgpa', 'age', 'city',
    'suggestion', 'remarks',
    'highly_interested', 'call_log', 'messages', 'visits', 'funnel_stage',
    'contract_signed', 'contract_date', 'payment_done', 'payment_date',
    'currency', 'english_test', 'english_score',
])]
class Lead extends Model
{
    const STATUSES = ['New', 'Call', 'Visit', 'Registered'];

    const SOURCES = ['Walk-in', 'Social Media', 'Reference', 'Website', 'Agent'];

    public function counselor()
    {
        return $this->belongsTo(User::class, 'counselor_id');
    }

    public function followUps()
    {
        return $this->hasMany(FollowUp::class);
    }

    public function documents()
    {
        return $this->hasMany(LeadDocument::class);
    }

    public function callLogs()
    {
        return $this->hasMany(\App\Models\CallLog::class);
    }

    public function communications()
    {
        return $this->hasMany(\App\Models\Communication::class);
    }

    public function reminders()
    {
        return $this->hasMany(\App\Models\LeadReminder::class);
    }

    const MATCH_LIMIT = 3;

    public function pinnedOpportunities()
    {
        return $this->belongsToMany(\App\Models\Opportunity::class, 'lead_opportunity')
                    ->wherePivot('status', 'pinned')
                    ->withPivot('status')
                    ->withTimestamps();
    }

    public function dismissedOpportunities()
    {
        return $this->belongsToMany(\App\Models\Opportunity::class, 'lead_opportunity')
                    ->wherePivot('status', 'dismissed')
                    ->withPivot('status')
                    ->withTimestamps();
    }

    /**
     * Top opportunities for the follow-ups card: counselor pins first, then the best
     * automatic matches. Pins are never cut; the total is capped at $limit.
     * Dismissed opportunities are excluded.
     */
    public function getMatchingOpportunities(int $limit = self::MATCH_LIMIT)
    {
        $pinned = $this->pinnedOpportunities()->get()->map(fn ($opp) => $this->markPinned($opp));

        $excludeIds = $this->dismissedOpportunities()->pluck('opportunities.id')
                           ->merge($pinned->pluck('id'))
                           ->all();

        $candidates = \App\Models\Opportunity::whereNotIn('id', $excludeIds)
            ->get()
            ->map(fn ($opp) => $this->scoreOpportunity($opp));

        // Without any criteria on the lead nothing can be scored, so no automatic matches.
        $candidates = $this->hasAnyCriteria()
            ? $candidates->filter(fn ($opp) => $opp->match_score > 0)
            : collect();

        $slots = max(0, $limit - $pinned->count());

        return $pinned->concat(
            $candidates->sortByDesc('match_score')->take($slots)->values()
        )->values();
    }

    /**
     * Every opportunity with its score and state, for the "Browse all" modal.
     * state: pinned | dismissed | auto. Pinned first, then by score, then name.
     */
    public function browseOpportunities()
    {
        $pinnedIds = $this->pinnedOpportunities()->pluck('opportunities.id')->all();
        $dismissedIds = $this->dismissedOpportunities()->pluck('opportunities.id')->all();

        return \App\Models\Opportunity::orderBy('name')->get()
            ->map(function ($opp) use ($pinnedIds, $dismissedIds) {
                if (in_array($opp->id, $pinnedIds, true)) {
                    $opp = $this->markPinned($opp);
                    $opp->state = 'pinned';
                    return $opp;
                }

                $opp = $this->scoreOpportunity($opp);
                $opp->state = in_array($opp->id, $dismissedIds, true) ? 'dismissed' : 'auto';
                return $opp;
            })
            ->sort(function ($a, $b) {
                $rank = fn ($o) => $o->state === 'pinned' ? 0 : 1;
                return [$rank($a), -$a->match_score, $a->name] <=> [$rank($b), -$b->match_score, $b->name];
            })
            ->values();
    }

    private function markPinned(\App\Models\Opportunity $opp): \App\Models\Opportunity
    {
        $opp->match_score = 100;
        $opp->match_reasons = ['Pinned by counselor'];
        $opp->is_pinned = true;
        $opp->state = 'pinned';

        return $opp;
    }

    private function hasAnyCriteria(): bool
    {
        return !empty($this->country) || !empty($this->desired_program) || !empty($this->budget)
            || !empty($this->last_qualification) || !empty($this->english_test);
    }

    private function scoreOpportunity(\App\Models\Opportunity $opp): \App\Models\Opportunity
    {
        $score = 0;
        $reasons = [];

        // Country match (30 points)
        if (!empty($this->country) && $opp->country && stripos($opp->country, $this->country) !== false) {
            $score += 30;
            $reasons[] = 'Country match';
        }

        // Program match (25 points)
        if (!empty($this->desired_program) && $opp->type && stripos($opp->type, $this->desired_program) !== false) {
            $score += 25;
            $reasons[] = 'Program match';
        }

        // Budget match (20 points) - only when the cost is known and fits
        if (!empty($this->budget) && $opp->cost !== null && (float) $opp->cost <= (float) $this->budget) {
            $score += 20;
            $reasons[] = 'Within budget';
        }

        // Qualification match (15 points)
        if (!empty($this->last_qualification) && $opp->requirements && stripos($opp->requirements, $this->last_qualification) !== false) {
            $score += 15;
            $reasons[] = 'Qualification match';
        }

        // English test match (10 points)
        if (!empty($this->english_test) && $opp->requirements && stripos($opp->requirements, $this->english_test) !== false) {
            $score += 10;
            $reasons[] = 'English test match';
        }

        $opp->match_score = $score;
        $opp->match_reasons = $reasons ?: ['No criteria matched'];
        $opp->is_pinned = false;
        $opp->state = 'auto';

        return $opp;
    }

    public function nextStatus(): string
    {
        $i = array_search($this->status, self::STATUSES);

        return self::STATUSES[($i + 1) % count(self::STATUSES)];
    }

    public function hasProfile(): bool
    {
        return $this->desired_program || $this->country || $this->budget || $this->last_qualification || $this->cgpa || $this->age || $this->city || $this->suggestion || $this->remarks;
    }

    public function getEngagementScore(): int
    {
        $score = 0;

        // Calls made (10 points each, max 50)
        $callCount = $this->callLogs()->count();
        $score += min($callCount * 10, 50);

        // Messages sent (5 points each, max 25)
        $messageCount = $this->messages ?? 0;
        $score += min($messageCount * 5, 25);

        // Visits (15 points each, max 30)
        $visitCount = $this->visits ?? 0;
        $score += min($visitCount * 15, 30);

        // Documents uploaded (10 points each, max 20)
        $docCount = $this->documents()->count();
        $score += min($docCount * 10, 20);

        // Profile completeness (15 points)
        if ($this->hasProfile()) {
            $score += 15;
        }

        // Highly interested (10 points)
        if ($this->highly_interested) {
            $score += 10;
        }

        // Contract signed (20 points)
        if ($this->contract_signed) {
            $score += 20;
        }

        // Payment done (20 points)
        if ($this->payment_done) {
            $score += 20;
        }

        return min($score, 100); // Cap at 100
    }

    public function getEngagementLevel(): string
    {
        $score = $this->getEngagementScore();
        if ($score >= 70) return 'High';
        if ($score >= 40) return 'Medium';
        return 'Low';
    }

    public function getCallLogArray(): array
    {
        return $this->call_log ? json_decode($this->call_log, true) : [];
    }

    public function getCallSequenceHtml(): string
    {
        $log = $this->getCallLogArray();
        $today = now()->format('Y-m-d');
        $gapDays = 3;
        $html = '<div style="display:flex;gap:6px;flex-wrap:wrap;">';

        for ($i = 0; $i < 3; $i++) {
            $label = 'Call ' . ($i + 1);
            if (isset($log[$i])) {
                $html .= '<span class="chip teal static">' . $label . ' ✓ ' . $log[$i] . '</span>';
            } elseif ($i === 0 || isset($log[$i - 1])) {
                $sinceDate = $i === 0 ? null : $log[$i - 1];
                if ($sinceDate) {
                    $daysSince = (strtotime($today) - strtotime($sinceDate)) / 86400;
                    $overdue = $daysSince >= $gapDays;
                    if ($overdue) {
                        $html .= '<span class="chip amber static">⏰ ' . $label . ' Due</span>';
                    } else {
                        $remaining = $gapDays - $daysSince;
                        $html .= '<span class="chip gray static">' . $label . ' — in ' . round($remaining) . 'd</span>';
                    }
                } else {
                    $html .= '<span class="chip amber static">⏰ ' . $label . ' Due</span>';
                }
            } else {
                $html .= '<span class="chip gray static">' . $label . ' — not yet</span>';
            }
        }

        $html .= '</div>';
        return $html;
    }
}
