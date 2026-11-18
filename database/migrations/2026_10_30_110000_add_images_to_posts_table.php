<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->json('images')->nullable();
        });

        DB::table('posts')->orderBy('id')->chunkById(100, function ($posts) {
            $images = DB::table('post_images')->whereIn('post_id', $posts->pluck('id'))
                ->orderBy('sort_order')->orderBy('id')->get()->groupBy('post_id');

            foreach ($posts as $post) {
                DB::table('posts')->where('id', $post->id)->update([
                    'images' => json_encode(($images->get($post->id) ?? collect())->pluck('path')->all(), JSON_THROW_ON_ERROR),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('posts', fn (Blueprint $table) => $table->dropColumn('images'));
    }
};
