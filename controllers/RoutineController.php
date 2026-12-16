<?php

declare(strict_types=1);

/**
 * Controlador del Módulo 3 — Gestión de Rutinas de Ejercicios (ADR-003).
 */
class RoutineController
{
    private WorkoutRoutine $routineModel;
    private RoutineExercise $exerciseModel;
    private Member $memberModel;
    private Instructor $instructorModel;

    public function __construct(
        ?WorkoutRoutine $routineModel = null,
        ?RoutineExercise $exerciseModel = null,
        ?Member $memberModel = null,
        ?Instructor $instructorModel = null
    ) {
        $this->routineModel = $routineModel ?? new WorkoutRoutine();
        $this->exerciseModel = $exerciseModel ?? new RoutineExercise();
        $this->memberModel = $memberModel ?? new Member();
        $this->instructorModel = $instructorModel ?? new Instructor();
    }

    /**
     * Lista rutinas con filtros opcionales por miembro, estado e instructor.
     */
    public function index(): void
    {
        Auth::requirePermission('routine', 'index');

        $selectedMemberId = Validator::positiveInt($_GET['member_id'] ?? null);
        $selectedInstructorId = Validator::positiveInt($_GET['instructor_id'] ?? null);
        $rawStatus = Validator::trimmedString($_GET['status'] ?? '');
        $selectedStatus = Validator::inWhitelist($rawStatus, WorkoutRoutine::STATUSES) ? $rawStatus : null;

        $members = $this->memberModel->getAll();
        $instructors = $this->instructorModel->getAll();
        $routines = $this->routineModel->getAll($selectedMemberId, $selectedStatus, $selectedInstructorId);

        require __DIR__ . '/../views/routines/index.php';
    }

    /**
     * Muestra el detalle semanal (Lunes a Domingo) de una rutina y el formulario de ejercicios.
     */
    public function show(): void
    {
        Auth::requirePermission('routine', 'show');

        $id = Validator::positiveInt($_GET['id'] ?? null);
        if ($id === null) {
            Security::setFlash('error', 'Identificador de rutina inválido.');
            Security::redirect('/index.php?controller=routine&action=index');
        }

        $routine = $this->routineModel->getById($id);
        if (!is_array($routine)) {
            Security::setFlash('error', 'Rutina no encontrada.');
            Security::redirect('/index.php?controller=routine&action=index');
        }

        $exercisesByDay = $this->exerciseModel->getGroupedByDay($id);
        $exerciseErrors = [];
        $exerciseFormData = [
            'day_of_week' => '1',
            'exercise_name' => '',
            'sets' => '3',
            'reps' => '10-12',
            'rest_seconds' => '60',
            'display_order' => '1',
            'notes' => '',
        ];

        require __DIR__ . '/../views/routines/show.php';
    }

    /**
     * Muestra el formulario para crear una nueva rutina de ejercicios.
     */
    public function create(): void
    {
        Auth::requirePermission('routine', 'create');

        $activeMembers = $this->getActiveMembers();
        $activeInstructors = $this->instructorModel->getActive();
        $errors = [];
        $formData = [
            'member_id' => Validator::trimmedString($_GET['member_id'] ?? ''),
            'instructor_id' => '',
            'name' => '',
            'goal' => '',
            'level' => 'beginner',
            'start_date' => date('Y-m-d'),
            'end_date' => '',
            'status' => 'active',
            'notes' => '',
            'image_url' => '',
        ];

        require __DIR__ . '/../views/routines/create.php';
    }

    /**
     * Guarda una nueva cabecera de rutina (POST + CSRF).
     */
    public function store(): void
    {
        Auth::requirePermission('routine', 'store');
        Security::requirePostAndCsrf();

        $rawInput = [
            'member_id' => Validator::trimmedString($_POST['member_id'] ?? ''),
            'instructor_id' => Validator::trimmedString($_POST['instructor_id'] ?? ''),
            'name' => Validator::trimmedString($_POST['name'] ?? ''),
            'goal' => Validator::trimmedString($_POST['goal'] ?? ''),
            'level' => Validator::trimmedString($_POST['level'] ?? 'beginner'),
            'start_date' => Validator::trimmedString($_POST['start_date'] ?? ''),
            'end_date' => Validator::trimmedString($_POST['end_date'] ?? ''),
            'status' => 'active',
            'notes' => Validator::trimmedString($_POST['notes'] ?? ''),
            'image_url' => Validator::trimmedString($_POST['image_url'] ?? ''),
        ];

        [$errors, $sanitized] = $this->validateRoutine($rawInput, null, null);

        if (empty($errors) && $sanitized !== null) {
            $newId = $this->routineModel->create($sanitized);
            Security::setFlash('success', 'Rutina creada exitosamente. Ahora puedes agregar ejercicios por día.');
            Security::redirect('/index.php?controller=routine&action=show&id=' . $newId);
        }

        $activeMembers = $this->getActiveMembers();
        $activeInstructors = $this->instructorModel->getActive();
        $formData = $rawInput;

        require __DIR__ . '/../views/routines/create.php';
    }

    /**
     * Muestra el formulario para editar la cabecera de una rutina.
     */
    public function edit(): void
    {
        Auth::requirePermission('routine', 'edit');

        $id = Validator::positiveInt($_GET['id'] ?? null);
        if ($id === null) {
            Security::setFlash('error', 'Identificador de rutina inválido.');
            Security::redirect('/index.php?controller=routine&action=index');
        }

        $routine = $this->routineModel->getById($id);
        if (!is_array($routine)) {
            Security::setFlash('error', 'Rutina no encontrada.');
            Security::redirect('/index.php?controller=routine&action=index');
        }

        $members = $this->memberModel->getAll();
        $instructors = $this->instructorModel->getAll();
        $errors = [];
        $formData = [
            'id' => (int) $routine['id'],
            'member_id' => (string) $routine['member_id'],
            'instructor_id' => $routine['instructor_id'] !== null ? (string) $routine['instructor_id'] : '',
            'name' => (string) $routine['name'],
            'goal' => (string) ($routine['goal'] ?? ''),
            'level' => (string) $routine['level'],
            'start_date' => (string) $routine['start_date'],
            'end_date' => (string) ($routine['end_date'] ?? ''),
            'status' => (string) $routine['status'],
            'notes' => (string) ($routine['notes'] ?? ''),
            'image_url' => (string) ($routine['image_url'] ?? ''),
        ];

        require __DIR__ . '/../views/routines/edit.php';
    }

    /**
     * Actualiza la cabecera de una rutina existente (POST + CSRF).
     */
    public function update(): void
    {
        Auth::requirePermission('routine', 'update');
        Security::requirePostAndCsrf();

        $id = Validator::positiveInt($_POST['id'] ?? null);
        if ($id === null) {
            Security::setFlash('error', 'Identificador de rutina inválido.');
            Security::redirect('/index.php?controller=routine&action=index');
        }

        $existing = $this->routineModel->getById($id);
        if (!is_array($existing)) {
            Security::setFlash('error', 'Rutina no encontrada.');
            Security::redirect('/index.php?controller=routine&action=index');
        }

        $rawInput = [
            'id' => $id,
            'member_id' => Validator::trimmedString($_POST['member_id'] ?? ''),
            'instructor_id' => Validator::trimmedString($_POST['instructor_id'] ?? ''),
            'name' => Validator::trimmedString($_POST['name'] ?? ''),
            'goal' => Validator::trimmedString($_POST['goal'] ?? ''),
            'level' => Validator::trimmedString($_POST['level'] ?? ''),
            'start_date' => Validator::trimmedString($_POST['start_date'] ?? ''),
            'end_date' => Validator::trimmedString($_POST['end_date'] ?? ''),
            'status' => Validator::trimmedString($_POST['status'] ?? ''),
            'notes' => Validator::trimmedString($_POST['notes'] ?? ''),
            'image_url' => Validator::trimmedString($_POST['image_url'] ?? ''),
        ];

        $currentMemberId = (int) $existing['member_id'];
        $currentInstructorId = $existing['instructor_id'] !== null ? (int) $existing['instructor_id'] : null;

        [$errors, $sanitized] = $this->validateRoutine($rawInput, $currentMemberId, $currentInstructorId);

        if (empty($errors) && $sanitized !== null) {
            $this->routineModel->update($id, $sanitized);
            Security::setFlash('success', 'Rutina actualizada correctamente.');
            Security::redirect('/index.php?controller=routine&action=show&id=' . $id);
        }

        $members = $this->memberModel->getAll();
        $instructors = $this->instructorModel->getAll();
        $formData = $rawInput;

        require __DIR__ . '/../views/routines/edit.php';
    }

    /**
     * Alterna el estado de una rutina entre active y finished (POST + CSRF).
     */
    public function toggleStatus(): void
    {
        Auth::requirePermission('routine', 'toggleStatus');
        Security::requirePostAndCsrf();

        $id = Validator::positiveInt($_POST['id'] ?? null);
        if ($id === null) {
            Security::setFlash('error', 'Identificador de rutina inválido.');
            Security::redirect('/index.php?controller=routine&action=index');
        }

        $existing = $this->routineModel->getById($id);
        if (!is_array($existing)) {
            Security::setFlash('error', 'Rutina no encontrada.');
            Security::redirect('/index.php?controller=routine&action=index');
        }

        $newStatus = ((string) $existing['status'] === 'active') ? 'finished' : 'active';
        $this->routineModel->updateStatus($id, $newStatus);

        Security::setFlash(
            'success',
            $newStatus === 'finished'
                ? 'Rutina finalizada. Sus ejercicios se conservan en el historial.'
                : 'Rutina reactivada correctamente.'
        );

        $redirectTo = Validator::trimmedString($_POST['redirect'] ?? '');
        if ($redirectTo === 'show') {
            Security::redirect('/index.php?controller=routine&action=show&id=' . $id);
        }

        Security::redirect('/index.php?controller=routine&action=index');
    }

    /**
     * Agrega un ejercicio a una rutina activa (POST + CSRF).
     */
    public function addExercise(): void
    {
        Auth::requirePermission('routine', 'addExercise');
        Security::requirePostAndCsrf();

        $routineId = Validator::positiveInt($_POST['routine_id'] ?? null);
        if ($routineId === null) {
            Security::setFlash('error', 'Identificador de rutina inválido.');
            Security::redirect('/index.php?controller=routine&action=index');
        }

        $routine = $this->routineModel->getById($routineId);
        if (!is_array($routine)) {
            Security::setFlash('error', 'Rutina no encontrada.');
            Security::redirect('/index.php?controller=routine&action=index');
        }

        if ((string) $routine['status'] !== 'active') {
            Security::setFlash(
                'error',
                'No se pueden agregar ejercicios a una rutina finalizada. Reactívala primero.'
            );
            Security::redirect('/index.php?controller=routine&action=show&id=' . $routineId);
        }

        $rawInput = [
            'day_of_week' => Validator::trimmedString($_POST['day_of_week'] ?? ''),
            'exercise_name' => Validator::trimmedString($_POST['exercise_name'] ?? ''),
            'sets' => Validator::trimmedString($_POST['sets'] ?? ''),
            'reps' => Validator::trimmedString($_POST['reps'] ?? ''),
            'rest_seconds' => Validator::trimmedString($_POST['rest_seconds'] ?? '60'),
            'display_order' => Validator::trimmedString($_POST['display_order'] ?? '1'),
            'notes' => Validator::trimmedString($_POST['notes'] ?? ''),
        ];

        [$exerciseErrors, $sanitized] = $this->validateExercise($rawInput);

        if (empty($exerciseErrors) && $sanitized !== null) {
            $sanitized['routine_id'] = $routineId;
            $this->exerciseModel->create($sanitized);
            Security::setFlash('success', 'Ejercicio agregado a la rutina.');
            Security::redirect('/index.php?controller=routine&action=show&id=' . $routineId);
        }

        $exercisesByDay = $this->exerciseModel->getGroupedByDay($routineId);
        $exerciseFormData = $rawInput;

        require __DIR__ . '/../views/routines/show.php';
    }

    /**
     * Muestra el formulario para editar un ejercicio específico de una rutina activa.
     */
    public function editExercise(): void
    {
        Auth::requirePermission('routine', 'editExercise');

        $exerciseId = Validator::positiveInt($_GET['id'] ?? null);
        if ($exerciseId === null) {
            Security::setFlash('error', 'Identificador de ejercicio inválido.');
            Security::redirect('/index.php?controller=routine&action=index');
        }

        $exercise = $this->exerciseModel->getById($exerciseId);
        if (!is_array($exercise)) {
            Security::setFlash('error', 'Ejercicio no encontrado.');
            Security::redirect('/index.php?controller=routine&action=index');
        }

        $routineId = (int) $exercise['routine_id'];
        $routine = $this->routineModel->getById($routineId);
        if (!is_array($routine)) {
            Security::setFlash('error', 'Rutina asociada no encontrada.');
            Security::redirect('/index.php?controller=routine&action=index');
        }

        if ((string) $routine['status'] !== 'active') {
            Security::setFlash(
                'error',
                'No se pueden editar ejercicios de una rutina finalizada. Reactívala primero.'
            );
            Security::redirect('/index.php?controller=routine&action=show&id=' . $routineId);
        }

        $errors = [];
        $formData = [
            'id' => $exerciseId,
            'routine_id' => $routineId,
            'day_of_week' => (string) $exercise['day_of_week'],
            'exercise_name' => (string) $exercise['exercise_name'],
            'sets' => (string) $exercise['sets'],
            'reps' => (string) $exercise['reps'],
            'rest_seconds' => (string) $exercise['rest_seconds'],
            'display_order' => (string) $exercise['display_order'],
            'notes' => (string) ($exercise['notes'] ?? ''),
        ];

        require __DIR__ . '/../views/routines/edit_exercise.php';
    }

    /**
     * Actualiza un ejercicio existente de una rutina activa (POST + CSRF).
     */
    public function updateExercise(): void
    {
        Auth::requirePermission('routine', 'updateExercise');
        Security::requirePostAndCsrf();

        $exerciseId = Validator::positiveInt($_POST['id'] ?? null);
        if ($exerciseId === null) {
            Security::setFlash('error', 'Identificador de ejercicio inválido.');
            Security::redirect('/index.php?controller=routine&action=index');
        }

        $existing = $this->exerciseModel->getById($exerciseId);
        if (!is_array($existing)) {
            Security::setFlash('error', 'Ejercicio no encontrado.');
            Security::redirect('/index.php?controller=routine&action=index');
        }

        $routineId = (int) $existing['routine_id'];
        $routine = $this->routineModel->getById($routineId);
        if (!is_array($routine)) {
            Security::setFlash('error', 'Rutina asociada no encontrada.');
            Security::redirect('/index.php?controller=routine&action=index');
        }

        if ((string) $routine['status'] !== 'active') {
            Security::setFlash(
                'error',
                'No se pueden editar ejercicios de una rutina finalizada. Reactívala primero.'
            );
            Security::redirect('/index.php?controller=routine&action=show&id=' . $routineId);
        }

        $rawInput = [
            'id' => $exerciseId,
            'routine_id' => $routineId,
            'day_of_week' => Validator::trimmedString($_POST['day_of_week'] ?? ''),
            'exercise_name' => Validator::trimmedString($_POST['exercise_name'] ?? ''),
            'sets' => Validator::trimmedString($_POST['sets'] ?? ''),
            'reps' => Validator::trimmedString($_POST['reps'] ?? ''),
            'rest_seconds' => Validator::trimmedString($_POST['rest_seconds'] ?? ''),
            'display_order' => Validator::trimmedString($_POST['display_order'] ?? ''),
            'notes' => Validator::trimmedString($_POST['notes'] ?? ''),
        ];

        [$errors, $sanitized] = $this->validateExercise($rawInput);

        if (empty($errors) && $sanitized !== null) {
            $this->exerciseModel->update($exerciseId, $sanitized);
            Security::setFlash('success', 'Ejercicio actualizado correctamente.');
            Security::redirect('/index.php?controller=routine&action=show&id=' . $routineId);
        }

        $formData = $rawInput;
        require __DIR__ . '/../views/routines/edit_exercise.php';
    }

    /**
     * Elimina un ejercicio específico de una rutina activa (POST + CSRF).
     */
    public function deleteExercise(): void
    {
        Auth::requirePermission('routine', 'deleteExercise');
        Security::requirePostAndCsrf();

        $exerciseId = Validator::positiveInt($_POST['id'] ?? null);
        if ($exerciseId === null) {
            Security::setFlash('error', 'Identificador de ejercicio inválido.');
            Security::redirect('/index.php?controller=routine&action=index');
        }

        $existing = $this->exerciseModel->getById($exerciseId);
        if (!is_array($existing)) {
            Security::setFlash('error', 'Ejercicio no encontrado.');
            Security::redirect('/index.php?controller=routine&action=index');
        }

        $routineId = (int) $existing['routine_id'];
        $routine = $this->routineModel->getById($routineId);
        if (!is_array($routine)) {
            Security::setFlash('error', 'Rutina asociada no encontrada.');
            Security::redirect('/index.php?controller=routine&action=index');
        }

        if ((string) $routine['status'] !== 'active') {
            Security::setFlash(
                'error',
                'No se pueden eliminar ejercicios de una rutina finalizada. Reactívala primero.'
            );
            Security::redirect('/index.php?controller=routine&action=show&id=' . $routineId);
        }

        $this->exerciseModel->delete($exerciseId);
        Security::setFlash('success', 'Ejercicio eliminado de la rutina.');
        Security::redirect('/index.php?controller=routine&action=show&id=' . $routineId);
    }

    /**
     * Devuelve los miembros activos disponibles para nuevas rutinas.
     *
     * @return array<int, array<string, mixed>>
     */
    private function getActiveMembers(): array
    {
        return array_values(
            array_filter(
                $this->memberModel->getAll(),
                static fn (array $m): bool => ($m['status'] ?? '') === 'active'
            )
        );
    }

    /**
     * Valida en servidor los datos de cabecera de una rutina.
     *
     * @param array<string, mixed> $data
     * @return array{0: array<string, string>, 1: ?array{
     *     member_id: int,
     *     instructor_id: ?int,
     *     name: string,
     *     goal: ?string,
     *     level: string,
     *     start_date: string,
     *     end_date: ?string,
     *     status: string,
     *     notes: ?string,
     *     image_url: ?string
     * }}
     */
    private function validateRoutine(array $data, ?int $currentMemberId, ?int $currentInstructorId): array
    {
        $errors = [];

        $memberId = Validator::positiveInt($data['member_id'] ?? null);
        if ($memberId === null) {
            $errors['member_id'] = 'Debe seleccionar un miembro válido.';
        } else {
            $member = $this->memberModel->getById($memberId);
            if (!is_array($member)) {
                $errors['member_id'] = 'El miembro seleccionado no existe.';
            } elseif ($memberId !== $currentMemberId && ($member['status'] ?? '') !== 'active') {
                $errors['member_id'] = 'Solo se pueden asignar rutinas nuevas a miembros con estado activo.';
            }
        }

        $rawInstructorId = (string) ($data['instructor_id'] ?? '');
        $instructorId = null;
        if ($rawInstructorId !== '') {
            $instructorId = Validator::positiveInt($rawInstructorId);
            if ($instructorId === null) {
                $errors['instructor_id'] = 'El instructor seleccionado no es válido.';
            } else {
                $instructor = $this->instructorModel->getById($instructorId);
                if (!is_array($instructor)) {
                    $errors['instructor_id'] = 'El instructor seleccionado no existe.';
                } elseif ($instructorId !== $currentInstructorId && ($instructor['status'] ?? '') !== 'active') {
                    $errors['instructor_id'] = 'Solo se pueden asignar instructores activos a una rutina.';
                }
            }
        }

        $name = (string) ($data['name'] ?? '');
        if (!Validator::lengthBetween($name, 2, 120)) {
            $errors['name'] = 'El nombre de la rutina es obligatorio (2 a 120 caracteres).';
        }

        $goal = (string) ($data['goal'] ?? '');
        if ($goal !== '' && !Validator::lengthBetween($goal, 1, 100)) {
            $errors['goal'] = 'El objetivo no puede superar los 100 caracteres.';
        }

        $level = (string) ($data['level'] ?? '');
        if (!Validator::inWhitelist($level, WorkoutRoutine::LEVELS)) {
            $errors['level'] = 'El nivel seleccionado no es válido.';
        }

        $startDate = (string) ($data['start_date'] ?? '');
        if (!Validator::isValidDate($startDate)) {
            $errors['start_date'] = 'La fecha de inicio es obligatoria (YYYY-MM-DD).';
        }

        $endDate = (string) ($data['end_date'] ?? '');
        if ($endDate !== '') {
            if (!Validator::isValidDate($endDate)) {
                $errors['end_date'] = 'La fecha de fin debe tener formato YYYY-MM-DD.';
            } elseif (Validator::isValidDate($startDate) && $endDate < $startDate) {
                $errors['end_date'] = 'La fecha de fin no puede ser anterior a la fecha de inicio.';
            }
        }

        $status = (string) ($data['status'] ?? '');
        if (!Validator::inWhitelist($status, WorkoutRoutine::STATUSES)) {
            $errors['status'] = 'El estado seleccionado no es válido.';
        }

        $notes = (string) ($data['notes'] ?? '');
        if (strlen($notes) > 1000) {
            $errors['notes'] = 'Las observaciones no pueden superar los 1000 caracteres.';
        }

        $imageUrl = (string) ($data['image_url'] ?? '');
        if ($imageUrl !== '' && !Validator::isValidLocalImagePath($imageUrl)) {
            $errors['image_url'] = 'La imagen seleccionada no pertenece a la galería local permitida.';
        }

        if (!empty($errors) || $memberId === null) {
            return [$errors, null];
        }

        return [
            [],
            [
                'member_id' => $memberId,
                'instructor_id' => $instructorId,
                'name' => $name,
                'goal' => $goal !== '' ? $goal : null,
                'level' => $level,
                'start_date' => $startDate,
                'end_date' => $endDate !== '' ? $endDate : null,
                'status' => $status,
                'notes' => $notes !== '' ? $notes : null,
                'image_url' => $imageUrl !== '' ? $imageUrl : null,
            ],
        ];
    }

    /**
     * Valida en servidor los datos de un ejercicio de rutina.
     *
     * @param array<string, mixed> $data
     * @return array{0: array<string, string>, 1: ?array{
     *     day_of_week: int,
     *     exercise_name: string,
     *     sets: int,
     *     reps: string,
     *     rest_seconds: int,
     *     display_order: int,
     *     notes: ?string
     * }}
     */
    private function validateExercise(array $data): array
    {
        $errors = [];

        $dayOfWeek = Validator::positiveInt($data['day_of_week'] ?? null);
        if ($dayOfWeek === null || $dayOfWeek < 1 || $dayOfWeek > 7) {
            $errors['day_of_week'] = 'El día de la semana debe estar entre Lunes (1) y Domingo (7).';
        }

        $exerciseName = (string) ($data['exercise_name'] ?? '');
        if (!Validator::lengthBetween($exerciseName, 2, 120)) {
            $errors['exercise_name'] = 'El nombre del ejercicio es obligatorio (2 a 120 caracteres).';
        }

        $sets = Validator::positiveInt($data['sets'] ?? null);
        if ($sets === null || $sets > 50) {
            $errors['sets'] = 'Las series deben ser un número entero entre 1 y 50.';
        }

        $reps = (string) ($data['reps'] ?? '');
        if (!Validator::lengthBetween($reps, 1, 30)) {
            $errors['reps'] = 'Las repeticiones son obligatorias (1 a 30 caracteres, ej. 10-12 o 45 seg).';
        }

        $restSeconds = Validator::nonNegativeInt($data['rest_seconds'] ?? null);
        if ($restSeconds === null || $restSeconds > 600) {
            $errors['rest_seconds'] = 'El descanso debe ser un número entero entre 0 y 600 segundos.';
        }

        $displayOrder = Validator::positiveInt($data['display_order'] ?? null);
        if ($displayOrder === null || $displayOrder > 100) {
            $errors['display_order'] = 'El orden de ejecución debe ser un entero entre 1 y 100.';
        }

        $notes = (string) ($data['notes'] ?? '');
        if (strlen($notes) > 1000) {
            $errors['notes'] = 'Las observaciones no pueden superar los 1000 caracteres.';
        }

        if (
            !empty($errors)
            || $dayOfWeek === null
            || $sets === null
            || $restSeconds === null
            || $displayOrder === null
        ) {
            return [$errors, null];
        }

        return [
            [],
            [
                'day_of_week' => $dayOfWeek,
                'exercise_name' => $exerciseName,
                'sets' => $sets,
                'reps' => $reps,
                'rest_seconds' => $restSeconds,
                'display_order' => $displayOrder,
                'notes' => $notes !== '' ? $notes : null,
            ],
        ];
    }
}
