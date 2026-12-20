<?php

namespace Backend\Services;

require_once __DIR__ . '/../Libs/dompdf/autoload.inc.php'; // o vendor/autoload.php si usas Composer

use Backend\Interfaces\IHistoriaClinicaPdf;
use Backend\Interfaces\IHistoriaClinicaRepository;
use DateTime;
use Dompdf\Dompdf;
use Dompdf\Options;
use RuntimeException;

class HistoriaClinicaPdf implements IHistoriaClinicaPdf
{
    private const PLANTILLA = __DIR__ . '/../Templates/historia_clinica.php';

    public function __construct(private IHistoriaClinicaRepository $repo) {}

    public function generarParaCliente(int $idMascota, int $idCliente): string
    {
        $html = $this->generarHtml($idMascota, $idCliente);

        $opciones = new Options();
        $opciones->set('isRemoteEnabled', false);   // no descarga nada de internet
        $opciones->set('defaultFont', 'DejaVu Sans'); // soporta tildes y ñ

        $pdf = new Dompdf($opciones);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();

        return $pdf->output();
    }

    /** Útil para ver el diseño en el navegador mientras lo editas */
    public function generarHtml(int $idMascota, int $idCliente): string
    {
        $filas = $this->repo->obtenerHistoriaPorMascota($idMascota, $idCliente);

        if ($filas === []) {
            throw new RuntimeException('Mascota no encontrada');
        }

        $mascota = $filas[0];
        $mascota['FechaNacimiento'] = $this->fecha($mascota['FechaNacimiento']);

        $consultas = [];
        foreach ($filas as $f) {
            if ($f['IdConsulta'] === null) {
                continue;
            }
            $f['Fecha'] = $this->fecha($f['Fecha']);
            $consultas[] = $f;
        }

        return $this->renderizar(self::PLANTILLA, [
            'mascota'   => $mascota,
            'consultas' => $consultas,
        ]);
    }

    private function renderizar(string $plantilla, array $datos): string
    {
        $e = fn(?string $v): string => htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');

        extract($datos, EXTR_SKIP);

        ob_start();
        require $plantilla;

        return ob_get_clean();
    }

    private function fecha(?string $valor): string
    {
        return $valor === null ? 'No registrada' : (new DateTime($valor))->format('d/m/Y');
    }
}