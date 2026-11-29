<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookCoverRequest;
use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use App\Services\BookService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;

class BookController extends Controller
{
    public function __construct(private BookService $books) {}

    /**
     * Publik. Filter: search, category_id, available, print_status (Bagian 10.6).
     * Urutan bawaan menurut judul; sort=newest menaruh buku yang terakhir dimasukkan
     * paling atas (dipakai beranda). Diurutkan menurut id karena beberapa buku bisa
     * punya created_at yang sama.
     */
    public function index(Request $request)
    {
        $term = '%'.$request->query('search').'%';

        $books = Book::query()
            ->with('category')
            ->when($request->filled('search'), fn ($q) => $q->where(
                fn ($q) => $q->where('title', 'like', $term)->orWhere('author', 'like', $term)
            ))
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->integer('category_id')))
            ->when($request->boolean('available'), fn ($q) => $q->available())
            ->when($request->filled('print_status'), fn ($q) => $q->where('print_status', $request->query('print_status')))
            ->when(
                $request->query('sort') === 'newest',
                fn ($q) => $q->orderByDesc('id'),
                fn ($q) => $q->orderBy('title'),
            )
            ->paginate($this->perPage($request, 12));

        return BookResource::collection($books);
    }

    public function show(Book $book)
    {
        return new BookResource($book->load('category'));
    }

    public function store(StoreBookRequest $request)
    {
        $book = $this->books->create(
            Arr::except($request->validated(), ['confirm']),
            $request->boolean('confirm'),
        );

        return (new BookResource($book))->response()->setStatusCode(201);
    }

    public function update(UpdateBookRequest $request, Book $book)
    {
        return new BookResource($this->books->update($book, $request->validated()));
    }

    public function destroy(Book $book)
    {
        $this->books->delete($book);

        return $this->deleted();
    }

    /** Publik. Menyajikan gambar sampul; 404 bila buku belum punya sampul. */
    public function cover(Book $book)
    {
        $disk = Storage::disk(BookService::COVER_DISK);

        abort_unless($book->cover_path && $disk->exists($book->cover_path), 404);

        return $disk->response($book->cover_path, null, [
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }

    /** Admin. Mengunggah atau mengganti sampul (multipart, field "cover"). */
    public function storeCover(StoreBookCoverRequest $request, Book $book)
    {
        return new BookResource($this->books->setCover($book, $request->file('cover')));
    }

    /** Admin. Menghapus sampul; buku kembali memakai sampul bawaan di front-end. */
    public function destroyCover(Book $book)
    {
        return new BookResource($this->books->removeCover($book));
    }
}
