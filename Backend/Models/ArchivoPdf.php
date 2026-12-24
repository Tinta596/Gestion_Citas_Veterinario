<?php

namespace Backend\Models;

class ArchivoPdf
{
    public function __construct(
        public readonly string $contenido,
        public readonly string $nombre
    ) {}
}