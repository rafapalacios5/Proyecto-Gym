<?php

declare(strict_types=1);

/**
 * Controlador del Módulo 5 — Gestión de Accesos (entradas, salidas y auditoría).
 */
class AccessController
{
    private AccessLog $accessLogModel;
    private Member $memberModel;
    private Payment $paymentModel;

    public function __construct(
        ?AccessLog $accessLogModel = null,
        ?Member $memberModel = null,
        ?Payment $paymentModel = null
    ) {
        $this->accessLogModel = $accessLogModel ?? new AccessLog();
        $this->memberModel = $memberModel ?? new Member();
        $this->paymentModel = $paymentModel ?? new Payment();
    }

    /**
     * Panel principal de accesos: miembros actualmente dentro + bitácora filtrable.
     */
    public function index(): void
    {
        Auth::requirePermission('access', 'index');

        $selectedMemberId = Validator::positiveInt($_GET['member_id'] ?? null);
        $rawStatus = Validator::trimmedString($_GET['status'] ?? '');
        $selectedStatus = Validator::inWhitelist($rawStatus, AccessLog::STATUSES) ? $rawStatus : null;

        $rawDateFrom = Validator::trimmedString($_GET['date_from'] ?? '');
        $dateFrom = Validator::isValidDate($rawDateFrom) ? $rawDateFrom : null;

        $rawDateTo = Validator::trimmedString($_GET['date_to'] ?? '');
        $dateTo = Validator::isValidDate($rawDateTo) ? $rawDateTo : null;

        $members = $this->memberModel->getAll();
        $currentlyInside = $this->accessLogModel->getCurrentlyInside();
        $logs = $this->accessLogModel->getAll($selectedMemberId, $selectedStatus, $dateFrom, $dateTo);

        require __DIR__ . '/../views/access/index.php';
    }

    /**
     * Muestra el formulario para registrar un intento de ingreso al gimnasio.
     */
    public function create(): void
    {
        Auth::requirePermission('access', 'create');

        $members = $this->memberModel->getAll();
        $errors = [];
        $formData = [
            'member_id' => Validator::trimmedString($_GET['member_id'] ?? ''),
            'notes' => '',
        ];

        require __DIR__ . '/../views/access/create.php';
    }

    /**
     * Evalúa estado del miembro y vigencia ADR-004 y registra entrada (allowed o denied) vía POST + CSRF.
     */
    public function checkIn(): void
    {
        Auth::requirePermission('access', 'checkIn');
        Security::requirePostAndCsrf();

        $rawInput = [
            'member_id' => Validator::trimmedString($_POST['member_id'] ?? ''),
            'notes' => Validator::trimmedString($_POST['notes'] ?? ''),
        ];

        $errors = [];
        $memberId = Validator::positiveInt($rawInput['member_id']);
        if ($memberId === null) {
            $errors['member_id'] = 'Debe seleccionar un miembro válido.';
        }

        if (strlen($rawInput['notes']) > 1000) {
            $errors['notes'] = 'Las observaciones no pueden superar los 1000 caracteres.';
        }

        if (empty($errors) && $memberId !== null) {
            $currentUser = Auth::user();
            $registeredByUserId = is_array($currentUser) ? (int) $currentUser['id'] : null;

            try {
                $result = $this->accessLogModel->evaluateAndRecordCheckIn(
                    $memberId,
                    $registeredByUserId,
                    $rawInput['notes'] !== '' ? $rawInput['notes'] : null
                );

                if ($result['access_status'] === 'allowed') {
                    Security::setFlash('success', 'Acceso AUTORIZADO y entrada registrada correctamente.');
                } else {
                    Security::setFlash(
                        'warning',
                        'Acceso DENEGADO (registrado en bitácora). Motivo: '
                        . (string) ($result['denial_reason'] ?? 'No autorizado') . '.'
                    );
                }

                Security::redirect('/index.php?controller=access&action=index');
            } catch (DomainException $e) {
                $errors['member_id'] = $e->getMessage();
            }
        }

        $members = $this->memberModel->getAll();
        $formData = $rawInput;

        require __DIR__ . '/../views/access/create.php';
    }

    /**
     * Registra la salida (exit_at) de un acceso permitido abierto (POST + CSRF).
     */
    public function checkOut(): void
    {
        Auth::requirePermission('access', 'checkOut');
        Security::requirePostAndCsrf();

        $id = Validator::positiveInt($_POST['id'] ?? null);
        $redirectMemberId = Validator::positiveInt($_POST['member_id'] ?? null);

        if ($id === null) {
            Security::setFlash('error', 'Identificador de acceso inválido.');
            Security::redirect('/index.php?controller=access&action=index');
        }

        try {
            $this->accessLogModel->recordCheckOut($id);
            Security::setFlash('success', 'Salida registrada exitosamente.');
        } catch (DomainException $e) {
            Security::setFlash('error', $e->getMessage());
        }

        if ($redirectMemberId !== null) {
            Security::redirect('/index.php?controller=access&action=byMember&member_id=' . $redirectMemberId);
        }

        Security::redirect('/index.php?controller=access&action=index');
    }

    /**
     * Muestra el historial de accesos y estado de vigencia de un miembro específico.
     */
    public function byMember(): void
    {
        Auth::requirePermission('access', 'byMember');

        $memberId = Validator::positiveInt($_GET['member_id'] ?? null);
        if ($memberId === null) {
            Security::setFlash('error', 'Identificador de miembro inválido.');
            Security::redirect('/index.php?controller=access&action=index');
        }

        $member = $this->memberModel->getById($memberId);
        if (!is_array($member)) {
            Security::setFlash('error', 'Miembro no encontrado.');
            Security::redirect('/index.php?controller=access&action=index');
        }

        $activeCoverage = $this->paymentModel->getActiveCoverage($memberId);
        $logs = $this->accessLogModel->getAll($memberId, null, null, null);

        require __DIR__ . '/../views/access/member_history.php';
    }
}
