<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A link that a store or a batch had before the seller changed it.
 *
 * @property int $id
 * @property string $slug
 * @property int|null $store_id
 * @property int|null $batch_id
 */
#[Fillable(['slug', 'store_id', 'batch_id'])]
class OldLink extends Model {}
