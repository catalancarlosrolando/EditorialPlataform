<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('posts')->select('id', 'content')->orderBy('id')->chunkById(100, function ($posts) {
            foreach ($posts as $post) {
                $decoded = json_decode($post->content, true);
                if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
                    DB::table('posts')
                        ->where('id', $post->id)
                        ->update(['content' => json_encode(['text' => (string) $post->content])]);
                }
            }
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->json('content')->change();
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->text('content')->change();
        });

        DB::table('posts')->select('id', 'content')->orderBy('id')->chunkById(100, function ($posts) {
            foreach ($posts as $post) {
                $decoded = json_decode($post->content, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded) && array_key_exists('text', $decoded)) {
                    DB::table('posts')
                        ->where('id', $post->id)
                        ->update(['content' => (string) $decoded['text']]);
                }
            }
        });
    }
};
