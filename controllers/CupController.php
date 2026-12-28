<?php
require_once __DIR__.'/../models/Cup.php';

final class CupController
{
    public function __construct(private Cup $model) {}

    public function handle(): void
    {
        $id = (int)(SessionHelper::user()['id'] ?? 0);
        $admin = SessionHelper::isAdmin();
        $place = (int)($_GET['place'] ?? 1);
        if (!isset(Cup::PLACES[$place])) $place = 1;
        $url = 'index.php?action=cups&place='.$place;
        if (!$id && isset($_GET['signin'])) {
            $_SESSION['redirect_after_login'] = $url;
            header('Location: index.php?action=login');
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $field = static fn($k) => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
            if (!$id || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $field('csrf_token'))) {
                http_response_code(419);
                exit('Phiên không hợp lệ. Vui lòng tải lại trang.');
            }
            try {
                $message = $this->model->submit(
                    $id,
                    $field('op'),
                    $place,
                    strtoupper($field('token')),
                    strtoupper($field('cup')),
                    (int)$field('version'),
                    $field('borrower_name'),
                    $field('student_id'),
                    $field('borrower_phone')
                );
                $_SESSION['flash'] = ['type'=>'success','text'=>$message];
            } catch (DomainException $e) {
                $_SESSION['flash'] = ['type'=>'error','text'=>$e->getMessage()];
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $_SESSION['flash'] = ['type'=>'error','text'=>'Chưa lưu được. Vui lòng thử lại.'];
            }
            header('Location: '.$url, true, 303);
            exit;
        }
        $stock = $this->model->inventory();
        $available = [1=>0,2=>0];
        foreach ($stock as $item) if ($item['state']==='clean') $available[$item['station']]++;
        $loans = $id ? $this->model->loans($id,$admin) : [];
        $loanHistory = $admin ? $this->model->loanHistory() : [];
        $active = isset($loans[0]) && !$loans[0]['returned'] ? $loans[0] : null;
        $total = $id && !$admin ? $this->model->total($id) : 0;
        $rewards = $id && !$admin ? $this->model->rewards($id) : [];
        $pageTitle = $admin ? 'Quầy mượn trả cốc' : 'Mượn cốc';
        require __DIR__.'/../views/cups/index.php';
    }
}
