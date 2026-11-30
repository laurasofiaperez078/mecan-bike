<?php

namespace App\Repositories;

use App\Interfaces\UsuarioInterface;
use App\Models\Usuario;

class UsuarioRepository extends BaseRepository implements UsuarioInterface
{
    public function __construct(Usuario $usuario)
    {
        parent::__construct($usuario);
    }

    public function findByEmail(string $email)
    {
        return $this->model->where('email', $email)->first();
    }

    public function findByName(string $nombre)
    {
        return $this->model->where('nombre', $nombre)->first();
    }

    public function findByUser(string $usuario)
    {
        return $this->model->where('usuario', $usuario)->first();
    }

    public function findByDocument(string $documento)
    {
        return $this->model->where('documento', $documento)->first();
    }

    public function findByRol(string $rol)
    {
        return $this->model->where('rol', $rol)->get();
    }
}
