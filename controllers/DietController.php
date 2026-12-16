<?php

declare(strict_types=1);

/**
 * Controlador del Módulo 4 — Gestión de Alimentación y Dietas Semanales.
 *
 * Alcance estrictamente administrativo y organizativo (no emite recomendaciones
 * médicas ni diagnósticos nutricionales). Sin vinculación con instructores (ADR-003).
 */
class DietController
{
    private DietPlan $planModel;
    private DietMeal $mealModel;
    private Member $memberModel;

    public function __construct(
        ?DietPlan $planModel = null,
        ?DietMeal $mealModel = null,
        ?Member $memberModel = null
    ) {
        $this->planModel = $planModel ?? new DietPlan();
        $this->mealModel = $mealModel ?? new DietMeal();
        $this->memberModel = $memberModel ?? new Member();
    }

    /**
     * Lista planes alimenticios filtrables por miembro y estado.
     */
    public function index(): void
    {
        Auth::requirePermission('diet', 'index');

        $selectedMemberId = Validator::positiveInt($_GET['member_id'] ?? null);
        $rawStatus = Validator::trimmedString($_GET['status'] ?? '');
        $selectedStatus = Validator::inWhitelist($rawStatus, DietPlan::STATUSES) ? $rawStatus : null;

        $members = $this->memberModel->getAll();
        $plans = $this->planModel->getAll($selectedMemberId, $selectedStatus);

        require __DIR__ . '/../views/diets/index.php';
    }

    /**
     * Muestra la dieta semanal organizada (Lunes–Domingo x 5 tiempos) con totales diarios.
     */
    public function show(): void
    {
        Auth::requirePermission('diet', 'show');

        $id = Validator::positiveInt($_GET['id'] ?? null);
        if ($id === null) {
            Security::setFlash('error', 'Identificador de plan alimenticio inválido.');
            Security::redirect('/index.php?controller=diet&action=index');
        }

        $plan = $this->planModel->getById($id);
        if (!is_array($plan)) {
            Security::setFlash('error', 'Plan alimenticio no encontrado.');
            Security::redirect('/index.php?controller=diet&action=index');
        }

        $weeklyData = $this->mealModel->getWeeklyMatrix($id);
        $mealGrid = $weeklyData['grid'];
        $dailyTotals = $weeklyData['daily_totals'];

        $mealErrors = [];
        $mealFormData = [
            'day_of_week' => '1',
            'meal_type' => 'breakfast',
            'description' => '',
            'calories' => '',
            'notes' => '',
        ];

        // Precargar celda existente si el usuario seleccionó editar una comida desde la tabla
        $editDay = Validator::positiveInt($_GET['edit_day'] ?? null);
        $editMeal = Validator::trimmedString($_GET['edit_meal'] ?? '');
        if (
            $editDay !== null
            && $editDay >= 1
            && $editDay <= 7
            && Validator::inWhitelist($editMeal, DietMeal::mealTypeKeys())
        ) {
            $mealFormData['day_of_week'] = (string) $editDay;
            $mealFormData['meal_type'] = $editMeal;
            $existingCell = $mealGrid[$editDay][$editMeal] ?? null;
            if (is_array($existingCell)) {
                $mealFormData['description'] = (string) $existingCell['description'];
                $mealFormData['calories'] = $existingCell['calories'] !== null
                    ? (string) $existingCell['calories']
                    : '';
                $mealFormData['notes'] = (string) ($existingCell['notes'] ?? '');
            }
        }

        require __DIR__ . '/../views/diets/show.php';
    }

    /**
     * Muestra el formulario para crear un nuevo plan alimenticio semanal.
     */
    public function create(): void
    {
        Auth::requirePermission('diet', 'create');

        $activeMembers = $this->getActiveMembers();
        $errors = [];
        $formData = [
            'member_id' => Validator::trimmedString($_GET['member_id'] ?? ''),
            'name' => '',
            'goal' => '',
            'daily_calories_target' => '',
            'start_date' => date('Y-m-d'),
            'end_date' => '',
            'status' => 'active',
            'notes' => '',
            'image_url' => '',
        ];

        require __DIR__ . '/../views/diets/create.php';
    }

    /**
     * Registra un nuevo plan alimenticio (POST + CSRF).
     */
    public function store(): void
    {
        Auth::requirePermission('diet', 'store');
        Security::requirePostAndCsrf();

        $rawInput = [
            'member_id' => Validator::trimmedString($_POST['member_id'] ?? ''),
            'name' => Validator::trimmedString($_POST['name'] ?? ''),
            'goal' => Validator::trimmedString($_POST['goal'] ?? ''),
            'daily_calories_target' => Validator::trimmedString($_POST['daily_calories_target'] ?? ''),
            'start_date' => Validator::trimmedString($_POST['start_date'] ?? ''),
            'end_date' => Validator::trimmedString($_POST['end_date'] ?? ''),
            'status' => 'active',
            'notes' => Validator::trimmedString($_POST['notes'] ?? ''),
            'image_url' => Validator::trimmedString($_POST['image_url'] ?? ''),
        ];

        [$errors, $sanitized] = $this->validatePlan($rawInput, null);

        if (empty($errors) && $sanitized !== null) {
            $newId = $this->planModel->create($sanitized);
            Security::setFlash(
                'success',
                'Plan alimenticio registrado. Ahora puedes organizar las comidas semanales.'
            );
            Security::redirect('/index.php?controller=diet&action=show&id=' . $newId);
        }

        $activeMembers = $this->getActiveMembers();
        $formData = $rawInput;

        require __DIR__ . '/../views/diets/create.php';
    }

    /**
     * Muestra el formulario para editar la cabecera de un plan alimenticio.
     */
    public function edit(): void
    {
        Auth::requirePermission('diet', 'edit');

        $id = Validator::positiveInt($_GET['id'] ?? null);
        if ($id === null) {
            Security::setFlash('error', 'Identificador de plan alimenticio inválido.');
            Security::redirect('/index.php?controller=diet&action=index');
        }

        $plan = $this->planModel->getById($id);
        if (!is_array($plan)) {
            Security::setFlash('error', 'Plan alimenticio no encontrado.');
            Security::redirect('/index.php?controller=diet&action=index');
        }

        $members = $this->memberModel->getAll();
        $errors = [];
        $formData = [
            'id' => (int) $plan['id'],
            'member_id' => (string) $plan['member_id'],
            'name' => (string) $plan['name'],
            'goal' => (string) ($plan['goal'] ?? ''),
            'daily_calories_target' => $plan['daily_calories_target'] !== null
                ? (string) $plan['daily_calories_target']
                : '',
            'start_date' => (string) $plan['start_date'],
            'end_date' => (string) ($plan['end_date'] ?? ''),
            'status' => (string) $plan['status'],
            'notes' => (string) ($plan['notes'] ?? ''),
            'image_url' => (string) ($plan['image_url'] ?? ''),
        ];

        require __DIR__ . '/../views/diets/edit.php';
    }

    /**
     * Actualiza la cabecera de un plan alimenticio (POST + CSRF).
     */
    public function update(): void
    {
        Auth::requirePermission('diet', 'update');
        Security::requirePostAndCsrf();

        $id = Validator::positiveInt($_POST['id'] ?? null);
        if ($id === null) {
            Security::setFlash('error', 'Identificador de plan alimenticio inválido.');
            Security::redirect('/index.php?controller=diet&action=index');
        }

        $existing = $this->planModel->getById($id);
        if (!is_array($existing)) {
            Security::setFlash('error', 'Plan alimenticio no encontrado.');
            Security::redirect('/index.php?controller=diet&action=index');
        }

        $rawInput = [
            'id' => $id,
            'member_id' => Validator::trimmedString($_POST['member_id'] ?? ''),
            'name' => Validator::trimmedString($_POST['name'] ?? ''),
            'goal' => Validator::trimmedString($_POST['goal'] ?? ''),
            'daily_calories_target' => Validator::trimmedString($_POST['daily_calories_target'] ?? ''),
            'start_date' => Validator::trimmedString($_POST['start_date'] ?? ''),
            'end_date' => Validator::trimmedString($_POST['end_date'] ?? ''),
            'status' => Validator::trimmedString($_POST['status'] ?? ''),
            'notes' => Validator::trimmedString($_POST['notes'] ?? ''),
            'image_url' => Validator::trimmedString($_POST['image_url'] ?? ''),
        ];

        [$errors, $sanitized] = $this->validatePlan($rawInput, (int) $existing['member_id']);

        if (empty($errors) && $sanitized !== null) {
            $this->planModel->update($id, $sanitized);
            Security::setFlash('success', 'Plan alimenticio actualizado correctamente.');
            Security::redirect('/index.php?controller=diet&action=show&id=' . $id);
        }

        $members = $this->memberModel->getAll();
        $formData = $rawInput;

        require __DIR__ . '/../views/diets/edit.php';
    }

    /**
     * Alterna el estado de un plan alimenticio entre active y finished (POST + CSRF).
     */
    public function toggleStatus(): void
    {
        Auth::requirePermission('diet', 'toggleStatus');
        Security::requirePostAndCsrf();

        $id = Validator::positiveInt($_POST['id'] ?? null);
        if ($id === null) {
            Security::setFlash('error', 'Identificador de plan alimenticio inválido.');
            Security::redirect('/index.php?controller=diet&action=index');
        }

        $existing = $this->planModel->getById($id);
        if (!is_array($existing)) {
            Security::setFlash('error', 'Plan alimenticio no encontrado.');
            Security::redirect('/index.php?controller=diet&action=index');
        }

        $newStatus = ((string) $existing['status'] === 'active') ? 'finished' : 'active';
        $this->planModel->updateStatus($id, $newStatus);

        Security::setFlash(
            'success',
            $newStatus === 'finished'
                ? 'Plan alimenticio finalizado. Su programación semanal se conserva en el historial.'
                : 'Plan alimenticio reactivado correctamente.'
        );

        $redirectTo = Validator::trimmedString($_POST['redirect'] ?? '');
        if ($redirectTo === 'show') {
            Security::redirect('/index.php?controller=diet&action=show&id=' . $id);
        }

        Security::redirect('/index.php?controller=diet&action=index');
    }

    /**
     * Crea o actualiza una comida específica en la matriz semanal (POST + CSRF).
     */
    public function saveMeal(): void
    {
        Auth::requirePermission('diet', 'saveMeal');
        Security::requirePostAndCsrf();

        $planId = Validator::positiveInt($_POST['diet_plan_id'] ?? null);
        if ($planId === null) {
            Security::setFlash('error', 'Identificador de plan alimenticio inválido.');
            Security::redirect('/index.php?controller=diet&action=index');
        }

        $plan = $this->planModel->getById($planId);
        if (!is_array($plan)) {
            Security::setFlash('error', 'Plan alimenticio no encontrado.');
            Security::redirect('/index.php?controller=diet&action=index');
        }

        if ((string) $plan['status'] !== 'active') {
            Security::setFlash(
                'error',
                'No se pueden modificar comidas de un plan finalizado. Reactívalo primero.'
            );
            Security::redirect('/index.php?controller=diet&action=show&id=' . $planId);
        }

        $rawInput = [
            'day_of_week' => Validator::trimmedString($_POST['day_of_week'] ?? ''),
            'meal_type' => Validator::trimmedString($_POST['meal_type'] ?? ''),
            'description' => Validator::trimmedString($_POST['description'] ?? ''),
            'calories' => Validator::trimmedString($_POST['calories'] ?? ''),
            'notes' => Validator::trimmedString($_POST['notes'] ?? ''),
        ];

        [$mealErrors, $sanitized] = $this->validateMeal($rawInput);

        if (empty($mealErrors) && $sanitized !== null) {
            $sanitized['diet_plan_id'] = $planId;
            $this->mealModel->saveMeal($sanitized);
            Security::setFlash(
                'success',
                sprintf(
                    'Comida guardada para %s (%s).',
                    DietMeal::dayLabel($sanitized['day_of_week']),
                    DietMeal::mealTypeLabel($sanitized['meal_type'])
                )
            );
            Security::redirect('/index.php?controller=diet&action=show&id=' . $planId);
        }

        $weeklyData = $this->mealModel->getWeeklyMatrix($planId);
        $mealGrid = $weeklyData['grid'];
        $dailyTotals = $weeklyData['daily_totals'];
        $mealFormData = $rawInput;

        require __DIR__ . '/../views/diets/show.php';
    }

    /**
     * Elimina una comida registrada de un plan activo (POST + CSRF).
     */
    public function deleteMeal(): void
    {
        Auth::requirePermission('diet', 'deleteMeal');
        Security::requirePostAndCsrf();

        $mealId = Validator::positiveInt($_POST['id'] ?? null);
        if ($mealId === null) {
            Security::setFlash('error', 'Identificador de comida inválido.');
            Security::redirect('/index.php?controller=diet&action=index');
        }

        $meal = $this->mealModel->getById($mealId);
        if (!is_array($meal)) {
            Security::setFlash('error', 'Comida no encontrada.');
            Security::redirect('/index.php?controller=diet&action=index');
        }

        $planId = (int) $meal['diet_plan_id'];
        $plan = $this->planModel->getById($planId);
        if (!is_array($plan)) {
            Security::setFlash('error', 'Plan alimenticio asociado no encontrado.');
            Security::redirect('/index.php?controller=diet&action=index');
        }

        if ((string) $plan['status'] !== 'active') {
            Security::setFlash(
                'error',
                'No se pueden eliminar comidas de un plan finalizado. Reactívalo primero.'
            );
            Security::redirect('/index.php?controller=diet&action=show&id=' . $planId);
        }

        $this->mealModel->delete($mealId);
        Security::setFlash('success', 'Comida eliminada del plan semanal.');
        Security::redirect('/index.php?controller=diet&action=show&id=' . $planId);
    }

    /**
     * Obtiene los miembros activos disponibles para crear nuevos planes.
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
     * Valida en servidor la cabecera de un plan alimenticio.
     *
     * @param array<string, mixed> $data
     * @return array{0: array<string, string>, 1: ?array{
     *     member_id: int,
     *     name: string,
     *     goal: ?string,
     *     daily_calories_target: ?int,
     *     start_date: string,
     *     end_date: ?string,
     *     status: string,
     *     notes: ?string,
     *     image_url: ?string
     * }}
     */
    private function validatePlan(array $data, ?int $currentMemberId): array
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
                $errors['member_id'] = 'Solo se pueden asignar planes nuevos a miembros activos.';
            }
        }

        $name = (string) ($data['name'] ?? '');
        if (!Validator::lengthBetween($name, 2, 120)) {
            $errors['name'] = 'El nombre del plan es obligatorio (2 a 120 caracteres).';
        }

        $goal = (string) ($data['goal'] ?? '');
        if ($goal !== '' && !Validator::lengthBetween($goal, 1, 100)) {
            $errors['goal'] = 'El objetivo general no puede superar los 100 caracteres.';
        }

        $rawTarget = (string) ($data['daily_calories_target'] ?? '');
        $dailyCaloriesTarget = null;
        if ($rawTarget !== '') {
            $dailyCaloriesTarget = Validator::positiveInt($rawTarget);
            if ($dailyCaloriesTarget === null || $dailyCaloriesTarget < 800 || $dailyCaloriesTarget > 10000) {
                $errors['daily_calories_target'] =
                    'La meta calórica diaria referencial debe estar entre 800 y 10000 kcal.';
            }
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
        if (!Validator::inWhitelist($status, DietPlan::STATUSES)) {
            $errors['status'] = 'El estado seleccionado no es válido.';
        }

        $notes = (string) ($data['notes'] ?? '');
        if (strlen($notes) > 1000) {
            $errors['notes'] = 'Las notas no pueden superar los 1000 caracteres.';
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
                'name' => $name,
                'goal' => $goal !== '' ? $goal : null,
                'daily_calories_target' => $dailyCaloriesTarget,
                'start_date' => $startDate,
                'end_date' => $endDate !== '' ? $endDate : null,
                'status' => $status,
                'notes' => $notes !== '' ? $notes : null,
                'image_url' => $imageUrl !== '' ? $imageUrl : null,
            ],
        ];
    }

    /**
     * Valida en servidor una comida semanal.
     *
     * @param array<string, mixed> $data
     * @return array{0: array<string, string>, 1: ?array{
     *     day_of_week: int,
     *     meal_type: string,
     *     description: string,
     *     calories: ?int,
     *     notes: ?string
     * }}
     */
    private function validateMeal(array $data): array
    {
        $errors = [];

        $dayOfWeek = Validator::positiveInt($data['day_of_week'] ?? null);
        if ($dayOfWeek === null || $dayOfWeek < 1 || $dayOfWeek > 7) {
            $errors['day_of_week'] = 'El día de la semana debe estar entre Lunes (1) y Domingo (7).';
        }

        $mealType = (string) ($data['meal_type'] ?? '');
        if (!Validator::inWhitelist($mealType, DietMeal::mealTypeKeys())) {
            $errors['meal_type'] = 'El tiempo de comida seleccionado no es válido.';
        }

        $description = (string) ($data['description'] ?? '');
        if (!Validator::lengthBetween($description, 2, 1000)) {
            $errors['description'] = 'La descripción de la comida es obligatoria (2 a 1000 caracteres).';
        }

        $rawCalories = (string) ($data['calories'] ?? '');
        $calories = null;
        if ($rawCalories !== '') {
            $calories = Validator::nonNegativeInt($rawCalories);
            if ($calories === null || $calories > 5000) {
                $errors['calories'] = 'Las calorías estimadas deben ser un entero entre 0 y 5000.';
            }
        }

        $notes = (string) ($data['notes'] ?? '');
        if (strlen($notes) > 1000) {
            $errors['notes'] = 'Las observaciones no pueden superar los 1000 caracteres.';
        }

        if (!empty($errors) || $dayOfWeek === null) {
            return [$errors, null];
        }

        return [
            [],
            [
                'day_of_week' => $dayOfWeek,
                'meal_type' => $mealType,
                'description' => $description,
                'calories' => $calories,
                'notes' => $notes !== '' ? $notes : null,
            ],
        ];
    }
}
