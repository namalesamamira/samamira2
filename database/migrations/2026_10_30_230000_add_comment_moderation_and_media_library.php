<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comments', fn (Blueprint $table) => $table->timestamp('rejected_at')->nullable());
        Schema::create('media_images', function (Blueprint $table) {
            $table->id();
            $table->string('filename')->unique();
            $table->string('original_name')->nullable();
            $table->string('alt')->nullable();
            $table->text('caption')->nullable();
            $table->unsignedTinyInteger('focal_x')->default(50);
            $table->unsignedTinyInteger('focal_y')->default(50);
            $table->timestamps();
        });
        DB::table('posts')->orderBy('id')->chunkById(100, function ($posts) {
            foreach ($posts as $post) {
                foreach (json_decode($post->images ?? '[]', true, flags: JSON_THROW_ON_ERROR) as $filename) {
                    if (preg_match('/^[a-zA-Z0-9][a-zA-Z0-9._-]*\.(?:jpe?g|png|gif)$/Di', $filename)) {
                        DB::table('media_images')->insertOrIgnore([
                            'filename' => $filename, 'original_name' => $filename,
                            'created_at' => now(), 'updated_at' => now(),
                        ]);
                    }
                }
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_images');
        Schema::table('comments', fn (Blueprint $table) => $table->dropColumn('rejected_at'));
    }
};
