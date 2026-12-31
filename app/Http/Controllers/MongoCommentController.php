<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Mongo\MongoComment;
use App\Models\Mongo\UserActivity;
use App\Models\User;
use Illuminate\Http\Request;

class MongoCommentController extends Controller
{
    public function index(Article $article, MongoComment $comments, UserActivity $activities)
    {
        $this->ensurePublished($article);

        if (auth()->check()) {
            $activities->record((int) auth()->id(), 'post_view', null, (int) $article->id);
        }

        $commentPage = $comments->forPost((int) $article->id);
        $userIds = collect($commentPage['items'])->pluck('user_id')->unique()->all();
        $commentAuthors = $userIds === []
            ? collect()
            : User::whereIn('id', $userIds)->get()->keyBy('id');

        return response()->view('partials.mongo-comments', compact('commentPage', 'commentAuthors'));
    }

    public function store(Request $request, Article $article, MongoComment $comments)
    {
        $this->ensurePublished($article);

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:2000'],
        ]);

        $comments->insert([
            'post_id' => (int) $article->id,
            'user_id' => (int) $request->user()->id,
            'content' => $validated['content'],
        ]);

        return redirect()->to(route('article.show', $article).'#comments')
            ->with('success', 'Bình luận đã được gửi.');
    }

    public function update(Request $request, string $commentId, MongoComment $comments)
    {
        $comment = $comments->findById($commentId);
        abort_if($comment === null, 404);
        $this->authorizeDocument($comment);

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:2000'],
        ]);

        abort_unless($comments->updateById($commentId, ['content' => $validated['content']]), 404);

        return back()->with('success', 'Bình luận đã được cập nhật.');
    }

    public function destroy(string $commentId, MongoComment $comments)
    {
        $comment = $comments->findById($commentId);
        abort_if($comment === null, 404);
        $this->authorizeDocument($comment);
        abort_unless($comments->deleteById($commentId), 404);

        return back()->with('success', 'Bình luận đã được xóa.');
    }

    private function ensurePublished(Article $article): void
    {
        abort_unless($article->status && $article->approval_status === 'approved', 404);
    }

    private function authorizeDocument(array $document): void
    {
        $user = auth()->user();
        abort_unless(
            $user !== null && ($user->isAdmin() || (int) $document['user_id'] === (int) $user->id),
            403
        );
    }
}
