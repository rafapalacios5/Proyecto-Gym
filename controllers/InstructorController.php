<?php

declare(strict_types=1);

/**
 * Controlador de Instructores (ADR-003 — gestionado exclusivamente por admin, sin cuentas de usuario).
 */
class InstructorController
{
    private Instructor $instructorModel;
    private ClassModel $classModel;
    private WorkoutRoutine $routineModel;

    public function __construct(
        ?Instructor $instructorModel = null,
        ?ClassModel $classModel = null,
        ?WorkoutRoutine $routineModel = null
    ) {
        $this->instructorModel = $instructorModel ?? new Instructor();
        $this->classModel = $classModel ?? new ClassModel();
        $this->routineModel = $routineModel ?? new WorkoutRoutine();
    }

    /**
     * Lista todos los instructores registrados.
     */
    public function index(): void
    {
        Auth::requirePermission('instructor', 'index');
        $instructors = $this->instructorModel->getAll();
        require __DIR__ . '/../views/instructors/index.php';
    }

    /**
     * Consulta individual de un instructor, sus clases/horarios y sus rutinas/miembros asignados.
     */
    public function show(): void
    {
        Auth::requirePermission('instructor', 'show');
        $id = Validator::positiveInt($_GET['id'] ?? null);

        if ($id === null) {
            Security::setFlash('error', 'Identificador de instructor inválido.');
            Security::redirect('/index.php?controller=instructor&action=index');
        }

        $instructor = $this->instructorModel->getById($id);
        if (!is_array($instructor)) {
            Security::setFlash('error', 'Instructor no encontrado.');
            Security::redirect('/index.php?controller=instructor&action=index');
        }

        $assignedClasses = $this->classModel->getByInstructorId($id);
        $assignedRoutines = $this->routineModel->getAll(null, null, $id);
        require __DIR__ . '/../views/instructors/show.php';
    }

    /**
     * Muestra el formulario para registrar un instructor.
     */
    public function create(): void
    {
        Auth::requirePermission('instructor', 'create');
        $errors = [];
        $formData = [
            'name' => '',
            'email' => '',
            'phone' => '',
            'specialization' => '',
            'hire_date' => date('Y-m-d'),
        ];
        require __DIR__ . '/../views/instructors/create.php';
    }

    /**
     * Registra un nuevo instructor (POST + CSRF).
     */
    public function store(): void
    {
        Auth::requirePermission('instructor', 'store');
        Security::requirePostAndCsrf();

        $formData = [
            'name' => Validator::trimmedString($_POST['name'] ?? ''),
            'email' => strtolower(Validator::trimmedString($_POST['email'] ?? '')),
            'phone' => Validator::trimmedString($_POST['phone'] ?? ''),
            'specialization' => Validator::trimmedString($_POST['specialization'] ?? ''),
            'hire_date' => Validator::trimmedString($_POST['hire_date'] ?? ''),
        ];

        [$errors, $sanitized] = $this->validate($formData, null, false);

        if (empty($errors) && $sanitized !== null) {
            $this->instructorModel->create($sanitized);
            Security::setFlash('success', 'Instructor registrado exitosamente.');
            Security::redirect('/index.php?controller=instructor&action=index');
        }

        require __DIR__ . '/../views/instructors/create.php';
    }

    /**
     * Muestra el formulario de edición de un instructor.
     */
    public function edit(): void
    {
        Auth::requirePermission('instructor', 'edit');
        $id = Validator::positiveInt($_GET['id'] ?? null);

        if ($id === null) {
            Security::setFlash('error', 'Identificador de instructor inválido.');
            Security::redirect('/index.php?controller=instructor&action=index');
        }

        $instructor = $this->instructorModel->getById($id);
        if (!is_array($instructor)) {
            Security::setFlash('error', 'Instructor no encontrado.');
            Security::redirect('/index.php?controller=instructor&action=index');
        }

        $errors = [];
        $formData = [
            'id' => (int) $instructor['id'],
            'name' => (string) $instructor['name'],
            'email' => (string) $instructor['email'],
            'phone' => (string) ($instructor['phone'] ?? ''),
            'specialization' => (string) ($instructor['specialization'] ?? ''),
            'hire_date' => (string) $instructor['hire_date'],
            'status' => (string) $instructor['status'],
        ];
        require __DIR__ . '/../views/instructors/edit.php';
    }

    /**
     * Actualiza los datos de un instructor (POST + CSRF).
     */
    public function update(): void
    {
        Auth::requirePermission('instructor', 'update');
        Security::requirePostAndCsrf();

        $id = Validator::positiveInt($_POST['id'] ?? null);
        if ($id === null) {
            Security::setFlash('error', 'Identificador de instructor inválido.');
            Security::redirect('/index.php?controller=instructor&action=index');
        }

        $existing = $this->instructorModel->getById($id);
        if (!is_array($existing)) {
            Security::setFlash('error', 'Instructor no encontrado.');
            Security::redirect('/index.php?controller=instructor&action=index');
        }

        $formData = [
            'id' => $id,
            'name' => Validator::trimmedString($_POST['name'] ?? ''),
            'email' => strtolower(Validator::trimmedString($_POST['email'] ?? '')),
            'phone' => Validator::trimmedString($_POST['phone'] ?? ''),
            'specialization' => Validator::trimmedString($_POST['specialization'] ?? ''),
            'hire_date' => Validator::trimmedString($_POST['hire_date'] ?? ''),
            'status' => Validator::trimmedString($_POST['status'] ?? ''),
        ];

        [$errors, $sanitized] = $this->validate($formData, $id, true);

        if (empty($errors) && $sanitized !== null) {
            $this->instructorModel->update($id, $sanitized);
            Security::setFlash('success', 'Instructor actualizado exitosamente.');
            Security::redirect('/index.php?controller=instructor&action=index');
        }

        require __DIR__ . '/../views/instructors/edit.php';
    }

    /**
     * Desactiva lógicamente a un instructor (POST + CSRF) preservando historial de clases y rutinas.
     */
    public function deactivate(): void
    {
        Auth::requirePermission('instructor', 'deactivate');
        Security::requirePostAndCsrf();

        $id = Validator::positiveInt($_POST['id'] ?? null);
        if ($id === null || !is_array($this->instructorModel->getById($id))) {
            Security::setFlash('error', 'Instructor no encontrado.');
            Security::redirect('/index.php?controller=instructor&action=index');
        }

        $this->instructorModel->updateStatus($id, 'inactive');
        Security::setFlash('success', 'Instructor desactivado correctamente.');
        Security::redirect('/index.php?controller=instructor&action=index');
    }

    /**
     * Reactiva un instructor (POST + CSRF).
     */
    public function activate(): void
    {
        Auth::requirePermission('instructor', 'activate');
        Security::requirePostAndCsrf();

        $id = Validator::positiveInt($_POST['id'] ?? null);
        if ($id === null || !is_array($this->instructorModel->getById($id))) {
            Security::setFlash('error', 'Instructor no encontrado.');
            Security::redirect('/index.php?controller=instructor&action=index');
        }

        $this->instructorModel->updateStatus($id, 'active');
        Security::setFlash('success', 'Instructor activado correctamente.');
        Security::redirect('/index.php?controller=instructor&action=index');
    }

    /**
     * Valida datos del instructor en el servidor.
     *
     * @param array<string, mixed> $data
     * @return array{0: array<string, string>, 1: ?array{
     *     name: string,
     *     email: string,
     *     phone: ?string,
     *     specialization: ?string,
     *     hire_date: string,
     *     status: string
     * }}
     */
    private function validate(array $data, ?int $excludeId, bool $requireStatus): array
    {
        $errors = [];

        $name = (string) ($data['name'] ?? '');
        if (!Validator::lengthBetween($name, 2, 100)) {
            $errors['name'] = 'El nombre es requerido (2 a 100 caracteres).';
        }

        $email = (string) ($data['email'] ?? '');
        if (!Validator::isValidEmail($email, 100)) {
            $errors['email'] = 'El email es requerido y debe tener un formato válido.';
        } elseif ($this->instructorModel->emailExists($email, $excludeId)) {
            $errors['email'] = 'El email ya está registrado para otro instructor.';
        }

        $phone = (string) ($data['phone'] ?? '');
        if ($phone !== '' && !Validator::lengthBetween($phone, 5, 20)) {
            $errors['phone'] = 'El teléfono debe tener entre 5 y 20 caracteres.';
        }

        $specialization = (string) ($data['specialization'] ?? '');
        if ($specialization !== '' && !Validator::lengthBetween($specialization, 2, 100)) {
            $errors['specialization'] = 'La especialización debe tener entre 2 y 100 caracteres.';
        }

        $hireDate = (string) ($data['hire_date'] ?? '');
        if (!Validator::isValidDate($hireDate)) {
            $errors['hire_date'] = 'La fecha de contratación es requerida (YYYY-MM-DD).';
        }

        $status = 'active';
        if ($requireStatus) {
            $status = (string) ($data['status'] ?? '');
            if (!Validator::inWhitelist($status, ['active', 'inactive'])) {
                $errors['status'] = 'El estado seleccionado no es válido.';
            }
        }

        if (!empty($errors)) {
            return [$errors, null];
        }

        return [
            [],
            [
                'name' => $name,
                'email' => $email,
                'phone' => $phone !== '' ? $phone : null,
                'specialization' => $specialization !== '' ? $specialization : null,
                'hire_date' => $hireDate,
                'status' => $status,
            ],
        ];
    }
}
