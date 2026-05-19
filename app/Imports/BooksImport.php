<?php

namespace App\Imports;

use App\Models\Book;
use App\Models\Category;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use Maatwebsite\Excel\Concerns\WithChunkReading;

class BooksImport implements ToModel, WithHeadingRow, WithValidation, WithBatchInserts, WithChunkReading
{
    /**
     * @param array $row
     *
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    public function model(array $row)
    {
        if ($this->isPreview) {
            $this->preview[] = $row;
            return null;
        }

        // Check for duplicates
        $existingBook = Book::where('isbn', $row['isbn'])->first();
        if ($existingBook) {
            $this->errors[] = [
                'row' => $row,
                'error' => 'Book with this ISBN already exists',
            ];
            $this->failureCount++;
            return null;
        }

        $category = Category::firstOrCreate(
            ['name' => $row['category']],
            ['description' => 'Imported category']
        );

        $this->successCount++;
        return new Book([
            'category_id' => $category->id,
            'title' => $row['title'],
            'author' => $row['author'],
            'isbn' => $row['isbn'],
            'description' => $row['description'] ?? '',
            'total_copies' => $row['total_copies'],
            'available_copies' => $row['total_copies'],
        ]);
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'author' => 'required|string|max:255',
            'isbn' => 'required|string|max:20',
            'category' => 'required|string',
            'total_copies' => 'required|integer|min:1',
        ];
    }

    public function batchSize(): int
    {
        return 100;
    }

    public function chunkSize(): int
    {
        return 100;
    }

    public function getErrors()
    {
        return $this->errors;
    }

    public function getSuccessCount()
    {
        return $this->successCount;
    }

    public function getFailureCount()
    {
        return $this->failureCount;
    }

    public function getPreview()
    {
        return $this->preview;
    }
}
