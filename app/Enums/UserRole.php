<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Pelatih = 'pelatih';
    case OrangTua = 'orang_tua';
    case Siswa = 'siswa';
}
