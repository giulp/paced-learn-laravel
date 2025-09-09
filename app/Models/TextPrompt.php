<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * TextPrompt entity.
 * @author giulp
 */
class TextPrompt extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The relationships that should always be touched.
     *
     * @var array
     */
    protected $touches = ['baseText'];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'question',
        'answer',
        'question_image',
        'answer_image',
        'repetitions',
        'interval',
        'easyness',
        'base_text_id',
        'section_range',
        'created',
        'updated',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'repetitions' => 'integer',
        'interval' => 'integer',
        'easyness' => 'float',
        'created' => 'datetime',
        'updated' => 'datetime',
        'deleted' => 'datetime',
    ];

    /**
     * The name of the "deleted at" column.
     *
     * @var string
     */
    const DELETED_AT = 'deleted';

    /**
     * Get the base text that owns the text prompt.
     */
    public function baseText()
    {
        return $this->belongsTo(BaseText::class);
    }

    /**
     * Calculate next review date based on spaced repetition algorithm
     */
    public function getNextReviewDate()
    {
        return now()->addDays($this->interval);
    }

    /**
     * Update spaced repetition parameters based on performance
     */
    public function updateSpacedRepetition(int $quality)
    {
        if ($quality >= 3) {
            if ($this->repetitions == 0) {
                $this->interval = 1;
            } elseif ($this->repetitions == 1) {
                $this->interval = 6;
            } else {
                $this->interval = ceil($this->interval * $this->easyness);
            }
            $this->repetitions += 1;
        } else {
            $this->repetitions = 0;
            $this->interval = 1;
        }

        $this->easyness = max(1.3, $this->easyness + (0.1 - (5 - $quality) * (0.08 + (5 - $quality) * 0.02)));
        $this->updated = now(); // Update the review timestamp
        $this->save();
    }

    /**
     * Check if this prompt is due for review
     */
    public function isDue(): bool
    {
        // If this is a new prompt (repetitions = 0), it's always due
        if ($this->repetitions == 0) {
            return true;
        }
        
        // Check if enough time has passed since last review
        $lastReview = $this->updated ?? $this->created_at;
        $daysSinceLastReview = now()->diffInDays($lastReview);
        
        return $daysSinceLastReview >= $this->interval;
    }
}
