<?php

declare(strict_types=1);

/**
 * Controlador del Módulo 1 — Gestión de Servicios (Catálogo + Contrataciones).
 */
class ServiceController
{
    private Service $serviceModel;
    private MemberService $memberServiceModel;
    private Member $memberModel;

    public function __construct(
        ?Service $serviceModel = null,
        ?MemberService $memberServiceModel = null,
        ?Member $memberModel = null
    ) {
        $this->serviceModel = $serviceModel ?? new Service();
        $this->memberServiceModel = $memberServiceModel ?? new MemberService();
        $this->memberModel = $memberModel ?? new Member();
    }

    /**
     * Lista el catálogo de servicios con filtro opcional por estado.
     */
    public function index(): void
    {
        Auth::requirePermission('service', 'index');

        $rawStatus = Validator::trimmedString($_GET['status'] ?? '');
        $statusFilter = Validator::inWhitelist($rawStatus, ['active', 'inactive']) ? $rawStatus : null;
        $services = $this->serviceModel->getAll($statusFilter);

        require __DIR__ . '/../views/services/index.php';
    }

    /**
     * Muestra el formulario para crear un nuevo servicio en el catálogo.
     */
    public function create(): void
    {
        Auth::requirePermission('service', 'create');

        $errors = [];
        $formData = [
            'name' => '',
            'description' => '',
            'price' => '',
            'duration_minutes' => '60',
            'status' => 'active',
        ];

        require __DIR__ . '/../views/services/create.php';
    }

    /**
     * Registra un nuevo servicio en el catálogo (POST + CSRF).
     */
    public function store(): void
    {
        Auth::requirePermission('service', 'store');
        Security::requirePostAndCsrf();

        $rawInput = [
            'name' => Validator::trimmedString($_POST['name'] ?? ''),
            'description' => Validator::trimmedString($_POST['description'] ?? ''),
            'price' => Validator::trimmedString($_POST['price'] ?? ''),
            'duration_minutes' => Validator::trimmedString($_POST['duration_minutes'] ?? ''),
            'status' => Validator::trimmedString($_POST['status'] ?? 'active'),
        ];

        [$errors, $sanitized] = $this->validateService($rawInput, null);

        if (empty($errors) && $sanitized !== null) {
            $this->serviceModel->create($sanitized);
            Security::setFlash('success', 'Servicio registrado exitosamente en el catálogo.');
            Security::redirect('/index.php?controller=service&action=index');
        }

        $formData = $rawInput;
        require __DIR__ . '/../views/services/create.php';
    }

    /**
     * Muestra el formulario para editar un servicio del catálogo.
     */
    public function edit(): void
    {
        Auth::requirePermission('service', 'edit');

        $id = Validator::positiveInt($_GET['id'] ?? null);
        if ($id === null) {
            Security::setFlash('error', 'Identificador de servicio inválido.');
            Security::redirect('/index.php?controller=service&action=index');
        }

        $service = $this->serviceModel->getById($id);
        if (!is_array($service)) {
            Security::setFlash('error', 'Servicio no encontrado.');
            Security::redirect('/index.php?controller=service&action=index');
        }

        $errors = [];
        $formData = [
            'id' => (int) $service['id'],
            'name' => (string) $service['name'],
            'description' => (string) ($service['description'] ?? ''),
            'price' => number_format((float) $service['price'], 2, '.', ''),
            'duration_minutes' => (string) $service['duration_minutes'],
            'status' => (string) $service['status'],
        ];

        require __DIR__ . '/../views/services/edit.php';
    }

    /**
     * Actualiza un servicio del catálogo (POST + CSRF).
     */
    public function update(): void
    {
        Auth::requirePermission('service', 'update');
        Security::requirePostAndCsrf();

        $id = Validator::positiveInt($_POST['id'] ?? null);
        if ($id === null) {
            Security::setFlash('error', 'Identificador de servicio inválido.');
            Security::redirect('/index.php?controller=service&action=index');
        }

        $existing = $this->serviceModel->getById($id);
        if (!is_array($existing)) {
            Security::setFlash('error', 'Servicio no encontrado.');
            Security::redirect('/index.php?controller=service&action=index');
        }

        $rawInput = [
            'id' => $id,
            'name' => Validator::trimmedString($_POST['name'] ?? ''),
            'description' => Validator::trimmedString($_POST['description'] ?? ''),
            'price' => Validator::trimmedString($_POST['price'] ?? ''),
            'duration_minutes' => Validator::trimmedString($_POST['duration_minutes'] ?? ''),
            'status' => Validator::trimmedString($_POST['status'] ?? ''),
        ];

        [$errors, $sanitized] = $this->validateService($rawInput, $id);

        if (empty($errors) && $sanitized !== null) {
            $this->serviceModel->update($id, $sanitized);
            Security::setFlash(
                'success',
                'Servicio actualizado. Las contrataciones previas conservan su precio histórico.'
            );
            Security::redirect('/index.php?controller=service&action=index');
        }

        $formData = $rawInput;
        require __DIR__ . '/../views/services/edit.php';
    }

    /**
     * Activa o desactiva un servicio del catálogo (POST + CSRF).
     */
    public function toggleStatus(): void
    {
        Auth::requirePermission('service', 'toggleStatus');
        Security::requirePostAndCsrf();

        $id = Validator::positiveInt($_POST['id'] ?? null);
        if ($id === null) {
            Security::setFlash('error', 'Identificador de servicio inválido.');
            Security::redirect('/index.php?controller=service&action=index');
        }

        $existing = $this->serviceModel->getById($id);
        if (!is_array($existing)) {
            Security::setFlash('error', 'Servicio no encontrado.');
            Security::redirect('/index.php?controller=service&action=index');
        }

        $newStatus = ($existing['status'] === 'active') ? 'inactive' : 'active';
        $this->serviceModel->updateStatus($id, $newStatus);

        Security::setFlash(
            'success',
            $newStatus === 'active'
                ? 'Servicio activado correctamente.'
                : 'Servicio desactivado correctamente (se conserva el historial de contrataciones).'
        );
        Security::redirect('/index.php?controller=service&action=index');
    }

    /**
     * Lista los servicios contratados por los miembros, filtrable por miembro y estado.
     */
    public function assignments(): void
    {
        Auth::requirePermission('service', 'assignments');

        $selectedMemberId = Validator::positiveInt($_GET['member_id'] ?? null);
        $rawStatus = Validator::trimmedString($_GET['status'] ?? '');
        $selectedStatus = Validator::inWhitelist($rawStatus, ['active', 'completed', 'cancelled'])
            ? $rawStatus
            : null;

        $members = $this->memberModel->getAll();
        $assignments = $this->memberServiceModel->getAll($selectedMemberId, $selectedStatus);

        require __DIR__ . '/../views/services/assignments.php';
    }

    /**
     * Muestra el formulario para contratar un servicio activo para un miembro activo.
     */
    public function assignForm(): void
    {
        Auth::requirePermission('service', 'assignForm');

        $activeServices = $this->serviceModel->getActive();
        $activeMembers = array_values(
            array_filter(
                $this->memberModel->getAll(),
                static fn (array $m): bool => ($m['status'] ?? '') === 'active'
            )
        );

        $errors = [];
        $formData = [
            'member_id' => Validator::trimmedString($_GET['member_id'] ?? ''),
            'service_id' => Validator::trimmedString($_GET['service_id'] ?? ''),
            'start_date' => date('Y-m-d'),
            'end_date' => '',
            'notes' => '',
        ];

        require __DIR__ . '/../views/services/assign.php';
    }

    /**
     * Registra la contratación de un servicio congelando el precio vigente del catálogo (POST + CSRF).
     */
    public function assignStore(): void
    {
        Auth::requirePermission('service', 'assignStore');
        Security::requirePostAndCsrf();

        $rawInput = [
            'member_id' => Validator::trimmedString($_POST['member_id'] ?? ''),
            'service_id' => Validator::trimmedString($_POST['service_id'] ?? ''),
            'start_date' => Validator::trimmedString($_POST['start_date'] ?? ''),
            'end_date' => Validator::trimmedString($_POST['end_date'] ?? ''),
            'notes' => Validator::trimmedString($_POST['notes'] ?? ''),
        ];

        [$errors, $sanitized] = $this->validateAssignment($rawInput);

        if (empty($errors) && $sanitized !== null) {
            $this->memberServiceModel->create($sanitized);
            Security::setFlash(
                'success',
                'Servicio contratado exitosamente (monto aplicado: $'
                . number_format($sanitized['price_applied'], 2) . ').'
            );
            Security::redirect('/index.php?controller=service&action=assignments');
        }

        $activeServices = $this->serviceModel->getActive();
        $activeMembers = array_values(
            array_filter(
                $this->memberModel->getAll(),
                static fn (array $m): bool => ($m['status'] ?? '') === 'active'
            )
        );
        $formData = $rawInput;

        require __DIR__ . '/../views/services/assign.php';
    }

    /**
     * Cambia el estado de una contratación (active, completed, cancelled) vía POST + CSRF.
     */
    public function updateAssignmentStatus(): void
    {
        Auth::requirePermission('service', 'updateAssignmentStatus');
        Security::requirePostAndCsrf();

        $id = Validator::positiveInt($_POST['id'] ?? null);
        $newStatus = Validator::trimmedString($_POST['status'] ?? '');

        if ($id === null || !Validator::inWhitelist($newStatus, ['active', 'completed', 'cancelled'])) {
            Security::setFlash('error', 'Parámetros inválidos para actualizar el estado de la contratación.');
            Security::redirect('/index.php?controller=service&action=assignments');
        }

        $existing = $this->memberServiceModel->getById($id);
        if (!is_array($existing)) {
            Security::setFlash('error', 'Contratación de servicio no encontrada.');
            Security::redirect('/index.php?controller=service&action=assignments');
        }

        $this->memberServiceModel->updateStatus($id, $newStatus);
        Security::setFlash(
            'success',
            'Estado de contratación actualizado a "' . MemberService::statusLabel($newStatus) . '".'
        );
        Security::redirect('/index.php?controller=service&action=assignments');
    }

    /**
     * Valida los campos de un servicio del catálogo en el servidor.
     *
     * @param array<string, mixed> $data
     * @return array{0: array<string, string>, 1: ?array{
     *     name: string,
     *     description: ?string,
     *     price: float,
     *     duration_minutes: int,
     *     status: string
     * }}
     */
    private function validateService(array $data, ?int $excludeId): array
    {
        $errors = [];

        $name = (string) ($data['name'] ?? '');
        if (!Validator::lengthBetween($name, 2, 100)) {
            $errors['name'] = 'El nombre del servicio es obligatorio (2 a 100 caracteres).';
        } elseif ($this->serviceModel->nameExists($name, $excludeId)) {
            $errors['name'] = 'Ya existe un servicio registrado con ese nombre.';
        }

        $price = Validator::nonNegativeDecimal($data['price'] ?? null);
        if ($price === null) {
            $errors['price'] = 'El precio debe ser un número mayor o igual a 0 (máximo 2 decimales).';
        }

        $durationMinutes = Validator::positiveInt($data['duration_minutes'] ?? null);
        if ($durationMinutes === null || $durationMinutes > 1440) {
            $errors['duration_minutes'] = 'La duración debe ser un entero entre 1 y 1440 minutos.';
        }

        $status = (string) ($data['status'] ?? '');
        if (!Validator::inWhitelist($status, ['active', 'inactive'])) {
            $errors['status'] = 'El estado seleccionado no es válido.';
        }

        $description = (string) ($data['description'] ?? '');
        if (strlen($description) > 1000) {
            $errors['description'] = 'La descripción no puede superar los 1000 caracteres.';
        }

        if (!empty($errors) || $price === null || $durationMinutes === null) {
            return [$errors, null];
        }

        return [
            [],
            [
                'name' => $name,
                'description' => $description,
                'price' => $price,
                'duration_minutes' => $durationMinutes,
                'status' => $status,
            ],
        ];
    }

    /**
     * Valida la contratación de un servicio y determina price_applied desde el servidor.
     *
     * @param array<string, mixed> $data
     * @return array{0: array<string, string>, 1: ?array{
     *     member_id: int,
     *     service_id: int,
     *     start_date: string,
     *     end_date: ?string,
     *     price_applied: float,
     *     notes: ?string
     * }}
     */
    private function validateAssignment(array $data): array
    {
        $errors = [];

        $memberId = Validator::positiveInt($data['member_id'] ?? null);
        if ($memberId === null) {
            $errors['member_id'] = 'Debe seleccionar un miembro válido.';
        } else {
            $member = $this->memberModel->getById($memberId);
            if (!is_array($member)) {
                $errors['member_id'] = 'El miembro seleccionado no existe.';
            } elseif (($member['status'] ?? '') !== 'active') {
                $errors['member_id'] = 'Solo los miembros con estado activo pueden contratar servicios.';
            }
        }

        $serviceId = Validator::positiveInt($data['service_id'] ?? null);
        $priceApplied = null;
        if ($serviceId === null) {
            $errors['service_id'] = 'Debe seleccionar un servicio válido.';
        } else {
            $service = $this->serviceModel->getById($serviceId);
            if (!is_array($service)) {
                $errors['service_id'] = 'El servicio seleccionado no existe.';
            } elseif (($service['status'] ?? '') !== 'active') {
                $errors['service_id'] = 'No se puede contratar un servicio inactivo.';
            } else {
                $priceApplied = (float) $service['price'];
            }
        }

        $startDate = (string) ($data['start_date'] ?? '');
        if (!Validator::isValidDate($startDate)) {
            $errors['start_date'] = 'La fecha de inicio es requerida (YYYY-MM-DD).';
        }

        $endDate = (string) ($data['end_date'] ?? '');
        if ($endDate !== '') {
            if (!Validator::isValidDate($endDate)) {
                $errors['end_date'] = 'La fecha de finalización debe tener formato YYYY-MM-DD.';
            } elseif (Validator::isValidDate($startDate) && $endDate < $startDate) {
                $errors['end_date'] = 'La fecha de finalización no puede ser anterior a la fecha de inicio.';
            }
        }

        $notes = (string) ($data['notes'] ?? '');
        if (strlen($notes) > 1000) {
            $errors['notes'] = 'Las notas no pueden superar los 1000 caracteres.';
        }

        if (!empty($errors) || $memberId === null || $serviceId === null || $priceApplied === null) {
            return [$errors, null];
        }

        return [
            [],
            [
                'member_id' => $memberId,
                'service_id' => $serviceId,
                'start_date' => $startDate,
                'end_date' => $endDate !== '' ? $endDate : null,
                'price_applied' => $priceApplied,
                'notes' => $notes,
            ],
        ];
    }
}
