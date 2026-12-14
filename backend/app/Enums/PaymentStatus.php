<?php

namespace App\Enums;

class PaymentStatus
{
    const MENUNGGU_PEMBAYARAN = 'MENUNGGU PEMBAYARAN';
    const MENUNGGU_COD        = 'MENUNGGU PEMBAYARAN DI TEMPAT';
    const LUNAS               = 'LUNAS';
    const GAGAL               = 'GAGAL';
    const KEDALUWARSA         = 'KEDALUWARSA';
    const DIBATALKAN          = 'DIBATALKAN';
    const DIPERIKSA           = 'DIPERIKSA';
}
