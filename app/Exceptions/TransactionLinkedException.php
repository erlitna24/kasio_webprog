<?php

namespace App\Exceptions;

use RuntimeException;

/** Dilempar saat transaksi hasil pembayaran tagihan coba diubah/dihapus dari menu Transaksi. */
class TransactionLinkedException extends RuntimeException
{
}
