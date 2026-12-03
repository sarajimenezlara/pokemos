<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;

class FileUploader
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/public/uploads/pokedex')]
        private string $targetDirectory,
        private SluggerInterface $slugger,
    ) {
    }

    /**
     * Guarda la imagen en public/uploads/pokedex y devuelve el nombre del archivo.
     */
    public function upload(UploadedFile $file): string
    {
        $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = $this->slugger->slug($originalFilename)->lower();
        $fileName = $safeFilename.'-'.uniqid().'.'.$file->guessExtension();

        $file->move($this->targetDirectory, $fileName);

        return $fileName;
    }

    public function remove(?string $fileName): void
    {
        if ($fileName && is_file($this->targetDirectory.'/'.$fileName)) {
            unlink($this->targetDirectory.'/'.$fileName);
        }
    }
}
