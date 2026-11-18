<?php

namespace Tests\Feature;

use App\Models\Post;
use Illuminate\Support\Facades\Crypt;
use Tests\BlogTestCase;

class CommentWorkflowTest extends BlogTestCase
{
    private function payload(Post $post): array
    {
        return [
            'author_name' => 'Reader', 'author_email' => 'private@example.test', 'body' => 'A thoughtful comment',
            'comment_token' => Crypt::encryptString(json_encode(['post' => $post->id, 'time' => now()->subSeconds(5)->timestamp])),
        ];
    }

    public function test_readers_can_submit_comments_for_moderation_and_emails_are_never_public(): void
    {
        $post = Post::factory()->published()->create();
        $this->post(route('blog.comments.store', $post->slug), $this->payload($post))
            ->assertRedirect(route('blog.show', $post->slug).'#comments')->assertSessionHas('status');
        $comment = $post->comments()->firstOrFail();
        $this->assertFalse($comment->approved);
        $this->get(route('blog.show', $post->slug))->assertDontSee('A thoughtful comment')->assertDontSee('private@example.test');
        $this->signInAs('editor');
        $this->get(route('admin.comments.index'))->assertOk()->assertSee('A thoughtful comment');
        $this->put(route('admin.comments.update', $comment), ['action' => 'approve'])->assertRedirect(route('admin.comments.index'));
        $this->get(route('blog.show', $post->slug))->assertSee('A thoughtful comment')->assertDontSee('private@example.test');
        $this->put(route('admin.comments.update', $comment), ['action' => 'reject'])->assertRedirect();
        $this->get('/admin/comments?status=rejected')->assertOk()->assertSee('A thoughtful comment');
        $this->get(route('blog.show', $post->slug))->assertDontSee('A thoughtful comment');
    }

    public function test_spam_guards_validate_honeypot_timing_token_and_link_limit(): void
    {
        $post = Post::factory()->published()->create();
        $data = $this->payload($post);
        $this->postJson(route('blog.comments.store', $post->slug), array_replace($data, ['website' => 'bot.example']))
            ->assertUnprocessable()->assertJsonValidationErrors('website');
        $this->postJson(route('blog.comments.store', $post->slug), array_replace($data, ['comment_token' => 'forged']))
            ->assertUnprocessable()->assertJsonValidationErrors('body');
        $tooFast = Crypt::encryptString(json_encode(['post' => $post->id, 'time' => now()->timestamp]));
        $this->postJson(route('blog.comments.store', $post->slug), array_replace($data, ['comment_token' => $tooFast]))
            ->assertUnprocessable()->assertJsonValidationErrors('body');
        $this->postJson(route('blog.comments.store', $post->slug), array_replace($data, ['body' => 'https://a.test https://b.test https://c.test']))
            ->assertUnprocessable()->assertJsonValidationErrors('body');
        $this->assertDatabaseCount('comments', 0);
    }

    public function test_expired_and_other_article_tokens_are_rejected_and_client_approval_is_ignored(): void
    {
        $post = Post::factory()->published()->create();
        $other = Post::factory()->published()->create();
        $expired = Crypt::encryptString(json_encode(['post' => $post->id, 'time' => now()->subHours(3)->timestamp]));
        $this->postJson(route('blog.comments.store', $post->slug), array_replace($this->payload($post), ['comment_token' => $expired]))
            ->assertUnprocessable()->assertJsonValidationErrors('body');
        $this->postJson(route('blog.comments.store', $post->slug), $this->payload($other))
            ->assertUnprocessable()->assertJsonValidationErrors('body');
        $this->post(route('blog.comments.store', $post->slug), $this->payload($post) + ['approved' => true])->assertRedirect();
        $this->assertFalse($post->comments()->firstOrFail()->approved);
    }

    public function test_drafts_do_not_accept_comments_and_comment_submissions_are_rate_limited(): void
    {
        $draft = Post::factory()->create();
        $this->post(route('blog.comments.store', $draft->slug), $this->payload($draft))->assertNotFound();
        $post = Post::factory()->published()->create();
        for ($i = 0; $i < 6; $i++) {
            $last = $this->postJson(route('blog.comments.store', $post->slug), $this->payload($post));
        }
        $last->assertTooManyRequests();
    }

    public function test_comment_moderation_is_restricted_and_actions_validated(): void
    {
        $post = Post::factory()->published()->create();
        $comment = $post->comments()->create(['author_name' => 'Reader', 'author_email' => 'a@b.test', 'body' => 'Hi']);
        $this->get('/admin/comments')->assertRedirect(route('login'));
        $this->signInAs('author');
        $this->put(route('admin.comments.update', $comment), ['action' => 'approve'])->assertForbidden();
        $this->signInAs();
        $this->putJson(route('admin.comments.update', $comment), ['action' => 'delete-all'])->assertUnprocessable();
        $this->getJson('/admin/comments?status=unknown')->assertUnprocessable();
    }
}
