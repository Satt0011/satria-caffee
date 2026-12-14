<?php
declare(strict_types=1);

final class ReportController extends Controller
{
    public function __construct(private PDO $db) {}

    public function index(): void
    {
        require_roles(['owner']);
        $from = $this->validDate((string)($_GET['from'] ?? date('Y-m-01')),'from');
        $to = $this->validDate((string)($_GET['to'] ?? date('Y-m-d')),'to');
        if ($from > $to) { [$from,$to]=[$to,$from]; }
        $start=$from.' 00:00:00'; $end=date('Y-m-d',strtotime($to.' +1 day')).' 00:00:00';
        $summary=$this->db->prepare("SELECT COUNT(*) total_transactions, COALESCE(SUM(total),0) gross_revenue, COALESCE(AVG(total),0) average_transaction, SUM(payment_method='tunai') cash_count, SUM(payment_method='qris') qris_count FROM transactions WHERE payment_status='berhasil' AND paid_at>=? AND paid_at<?");
        $summary->execute([$start,$end]); $stats=$summary->fetch(PDO::FETCH_ASSOC) ?: [];
        $status=$this->db->prepare("SELECT payment_status,COUNT(*) total FROM transactions WHERE created_at>=? AND created_at<? GROUP BY payment_status"); $status->execute([$start,$end]);
        $statusCounts=['berhasil'=>0,'menunggu_pembayaran'=>0,'dibatalkan'=>0]; foreach($status->fetchAll(PDO::FETCH_ASSOC) as $r){$statusCounts[$r['payment_status']]=(int)$r['total'];}
        $daily=$this->db->prepare("SELECT DATE(paid_at) report_date,COUNT(*) transaction_count,SUM(total) revenue FROM transactions WHERE payment_status='berhasil' AND paid_at>=? AND paid_at<? GROUP BY DATE(paid_at) ORDER BY report_date"); $daily->execute([$start,$end]); $dailyRows=$daily->fetchAll(PDO::FETCH_ASSOC);
        $products=$this->db->prepare("SELECT d.menu_name,SUM(d.quantity) quantity,SUM(d.subtotal) revenue FROM transaction_details d JOIN transactions t ON t.id=d.transaction_id WHERE t.payment_status='berhasil' AND t.paid_at>=? AND t.paid_at<? GROUP BY d.menu_id,d.menu_name ORDER BY quantity DESC,revenue DESC LIMIT 10"); $products->execute([$start,$end]);
        $recent=$this->db->prepare("SELECT t.id,t.invoice_number,t.customer_name,t.total,t.payment_method,t.paid_at,u.name cashier_name FROM transactions t JOIN users u ON u.id=t.cashier_id WHERE t.payment_status='berhasil' AND t.paid_at>=? AND t.paid_at<? ORDER BY t.paid_at DESC LIMIT 100"); $recent->execute([$start,$end]);
        $this->view('reports/index',['pageTitle'=>'Laporan Penjualan','from'=>$from,'to'=>$to,'stats'=>$stats,'statusCounts'=>$statusCounts,'dailyRows'=>$dailyRows,'products'=>$products->fetchAll(PDO::FETCH_ASSOC),'recent'=>$recent->fetchAll(PDO::FETCH_ASSOC)]);
    }

    public function export(): void
    {
        require_roles(['owner']);
        $from=$this->validDate((string)($_GET['from']??date('Y-m-01')),'from'); $to=$this->validDate((string)($_GET['to']??date('Y-m-d')),'to');
        if($from>$to){[$from,$to]=[$to,$from];}
        $q=$this->db->prepare("SELECT t.invoice_number,t.customer_name,u.name cashier_name,t.paid_at,t.payment_method,t.total FROM transactions t JOIN users u ON u.id=t.cashier_id WHERE t.payment_status='berhasil' AND t.paid_at>=? AND t.paid_at<? ORDER BY t.paid_at");
        $q->execute([$from.' 00:00:00',date('Y-m-d',strtotime($to.' +1 day')).' 00:00:00']);
        header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="laporan-satria-caffe-'.$from.'-'.$to.'.csv"');
        $out=fopen('php://output','w'); fwrite($out,"\xEF\xBB\xBF"); fputcsv($out,['Invoice','Pelanggan','Kasir','Waktu Pembayaran','Metode','Total']);
        while($row=$q->fetch(PDO::FETCH_ASSOC)){fputcsv($out,[$this->safeCsvText($row['invoice_number']),$this->safeCsvText($row['customer_name']),$this->safeCsvText($row['cashier_name']),$this->safeCsvText($row['paid_at']),$this->safeCsvText(strtoupper($row['payment_method'])),(int)$row['total']]);}
        fclose($out); exit;
    }

    private function safeCsvText(mixed $value): string
    {
        $text = (string) $value;
        // Cegah spreadsheet mengeksekusi nilai teks yang diawali karakter formula.
        if ($text !== '' && preg_match('/^[\s\x00-\x1F]*[=+@\-]/u', $text)) {
            return "'" . $text;
        }
        return $text;
    }

    private function validDate(string $value,string $fallback): string
    {
        $d=DateTime::createFromFormat('!Y-m-d',$value); return $d && $d->format('Y-m-d')===$value ? $value : date('Y-m-d',strtotime($fallback));
    }
}
