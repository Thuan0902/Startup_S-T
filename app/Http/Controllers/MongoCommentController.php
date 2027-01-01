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
        $userIds = collect($commentPage['items'])
            ->flatMap(fn ($comment) => [
                (int) $comment['user_id'],
                (int) ($comment['reply_to_user_id'] ?? 0),
            ])
            ->filter()
            ->unique()
            ->all();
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
            'parent_id' => ['nullable', 'string', 'size:24'],
        ]);

        $fields = [
            'post_id' => (int) $article->id,
            'user_id' => (int) $request->user()->id,
            'content' => $validated['content'],
        ];

        if (! empty($validated['parent_id'])) {
            $parent = $comments->findById($validated['parent_id']);
            abort_if($parent === null, 404);
            abort_unless((int) $parent['post_id'] === (int) $article->id, 404);
            $fields['parent_id'] = $validated['parent_id'];
            $fields['reply_to_user_id'] = (int) $parent['user_id'];
        }

        $comments->insert($fields);

        return redirect()->to(route('article.show', $article).'#comments')
            ->with('success', 'Bình luận đã được gửi.');
    }

    public function update(Request $request, string $commentId, MongoComment $comments)
    {
        $comment = $comments->findById($commentId);
        abort_if($comment === null, 404);
        $this->authorizeOwner($comment);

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
        $this->authorizeDelete($comment);
        abort_unless($comments->deleteTree($commentId), 404);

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

    private function authorizeOwner(array $document): void
    {
        $user = auth()->user();
        abort_unless(
            $user !== null && (int) $document['user_id'] === (int) $user->id,
            403
        );
    }

    private function authorizeDelete(array $document): void
    {
        $this->authorizeDocument($document);
    }
}
