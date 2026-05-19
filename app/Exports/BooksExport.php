<?php

namespace App\Exports;

use App\Models\Book;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class BooksExport implements FromCollection, WithHeadings, WithMapping
{
    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        return Book::with('category')->get();
    }

    public function headings(): array
    {
        return [
            'ID',
            'Title',
            'Author',
            'ISBN',
            'Category',
            'Total Copies',
            'Available Copies',
            'Added On'
        ];
    }

    public function map($book): array
    {
        return [
            $book->id,
            $book->title,
            $book->author,
            $book->isbn,
            $book->category ? $book->category->name : 'N/A',
            $book->total_copies,
            $book->available_copies,
            $book->created_at->format('Y-m-d H:i:s')
        ];
    }
}
