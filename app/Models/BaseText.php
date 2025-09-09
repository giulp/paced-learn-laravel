<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * BaseText entity.
 * @author giulp
 */
class BaseText extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'title',
        'content',
        'user_id',
        'created',
        'updated',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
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
     * Get the user that owns the base text.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the text prompts for the base text.
     */
    public function textPrompts()
    {
        return $this->hasMany(TextPrompt::class);
    }

    /**
     * The topics that belong to the base text.
     */
    public function topics()
    {
        return $this->belongsToMany(Topic::class, 'base_text_topic');
    }
}
