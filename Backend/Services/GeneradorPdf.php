
<?php 

require_once __DIR__ . '/../Libs/dompdf/autoload.inc.php';

use Dompdf\Dompdf;
use Dompdf\Options;
use Throwable;

class GeneradorPdf
{
    public function Rendereizar(string $plantilla, array $datos): string
    {
        $e = fn(mixed $v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
        $moneda = fn(float $v): string => '$' . number_format($v,2,',','.');

        extract($datos, EXTR_SKIP);

        ob_start();
        try {
            require $plantilla;
            return ob_get_clean();
        } catch (Throwable $t) {
            ob_end_clean();
            throw $t;
        }
    }

    public function convertir(string $html): string
    {
        $opciones = new Options();
        $opciones->set('isRemoteEnabled', false);
        $opciones->set('defaultFont', 'DejaVu Sans');

        $pdf = new Dompdf($opciones);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();

        return $pdf->output();
    }
}
?>