<?php

namespace App\Service;

use App\Entity\Evenement;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;

class ImageUploadService
{
    public function __construct(
        private readonly string $projectDir,
        private readonly SluggerInterface $slugger,
    ) {
    }

    public function upload(?UploadedFile $file): ?string
    {
        if (!$file) {
            return null;
        }

        $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeName = $this->slugger->slug($originalName)->lower();
        $extension = $file->getClientOriginalExtension();
        if (!$extension) {
            $extension = pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION) ?: 'bin';
        }

        $fileName = sprintf('%s-%s.%s', $safeName, uniqid('', true), strtolower($extension));
        $file->move($this->projectDir.'/public/uploads/events', $fileName);

        return $fileName;
    }

    public function getImagePath(Evenement $evenement): string
    {
        if ($evenement->getImage()) {
            return '/uploads/events/'.$evenement->getImage();
        }

        return match ($evenement->getCategorie()) {
            'Festival' => 'https://images.unsplash.com/photo-1506157786151-b8491531f063?auto=format&fit=crop&w=900&q=80',
            'Gastronomie' => 'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?auto=format&fit=crop&w=900&q=80',
            default => 'https://images.unsplash.com/photo-1514525253161-7a46d19cd819?auto=format&fit=crop&w=900&q=80',
        };
    }
}
