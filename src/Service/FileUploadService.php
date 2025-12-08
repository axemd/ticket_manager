<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\File\UploadedFile;

class FileUploadService
{
    public function __construct(private readonly string $projectDir)
    {
    }

    public function upload(UploadedFile $file, string $directory, ?string $oldFilename = null): string
    {
        $uploadPath = $this->projectDir . '/public/uploads/' . $directory;

        // Créer le dossier s'il n'existe pas
        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }

        // Supprimer l'ancien fichier si fourni
        if ($oldFilename) {
            $this->delete($directory, $oldFilename);
        }

        // Générer un nom unique
        $newFilename = uniqid() . '.' . $file->guessExtension();

        // Déplacer le fichier
        $file->move($uploadPath, $newFilename);

        return $newFilename;
    }

    public function delete(string $directory, string $filename): void
    {
        $filePath = $this->projectDir . '/public/uploads/' . $directory . '/' . $filename;
        if (file_exists($filePath)) {
            unlink($filePath);
        }
    }
}

