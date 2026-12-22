<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helper\CustomMessages;
use App\Helper\CustomVariables;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Support\Facades\Auth;
use App\Traits\{
    apiResponse,
    serviceHelper,
    configFileHandler,
    viewHelper,
    CacheHelper // Trait
};
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Collection;

abstract class Controller
{
    use AuthorizesRequests, ValidatesRequests;
    use apiResponse, serviceHelper, configFileHandler, viewHelper, CacheHelper;

    protected $service;
    protected CustomVariables $customVariables;
    protected CustomMessages $customMessages;
    protected string $bladeFolder = '';

    public function __construct($service = null)
    {
        $this->customVariables = app(CustomVariables::class);
        $this->customMessages  = app(CustomMessages::class);
        $this->service         = $service;
        $this->bladeFolder     = $service ? class_basename($service) : '';
    }

    // --------------------
    // GENERIC CREATE PAGE
    // --------------------
    public function createPage()
    {
        $model = $this->service->getModelInstance();

        $this->authorize('create', $model::class);

        $viewData = method_exists($this->service, 'getFormData')
            ? $this->service->getFormData()
            : [];

        return view($this->getBladePath(), $viewData);
    }
    // --------------------
    // GENERIC EDIT PAGE
    // --------------------
    public function editPage($id = null)
    {
        $id = request()->route('id') ?? $id;

        abort_if($id === null, 404);

        $model = $this->fetchResource($id);

        abort_if(!$model, 404);

        $this->authorize('update', $model);

        $viewData = ['data' => $model];

        if (method_exists($this->service, 'getFormData')) {
            $viewData = array_merge($viewData, $this->service->getFormData($model));
        }

        return view($this->getBladePath(), $viewData);
    }
    // --------------------
    // INDEX
    // --------------------
    public function index()
    {
        $modelClass = $this->service->getModelInstance()::class;

        $this->authorize('viewAny', $modelClass);

        $role = current_role() ?? 'guest';

        $page = request()->get('page', 1);

        $filters = request()->query();
        unset($filters['page']);
        ksort($filters);

        $cacheKey = $role
            . '_user_' . (string) Auth::id()
            . '_page_' . $page
            . '_' . md5(json_encode($filters));

        $roleScope = config('eager.models.' . $modelClass . '.role_scope', []);
        $cacheable = ($roleScope['cacheable'] ?? true) !== false;
        $loadItems = method_exists($this->service, 'getIndexItems')
            ? fn() => $this->service->getIndexItems($role)
            : fn() => $this->service->allByRole($role);

        $items = $cacheable
            ? $this->rememberCache(
                $modelClass,
                $loadItems,
                $cacheKey,
                60
            )
            : $loadItems();

        // Extra data from service (like stats, statuses)
        $extraData = method_exists($this->service, 'getIndexData')
            ? $this->service->getIndexData()
            : [];

        $serviceName = strtolower(class_basename($this->service));

        $viewData = array_merge(
            [$serviceName => $this->formatModelData($items)],
            $extraData
        );
        // dd($viewData);

        return $this->isApiRequest()
            ? $this->apiResponse($viewData)
            : view($this->getBladePath(), $viewData);
    }

    // --------------------
    // SHOW
    // --------------------
    public function show($id = null)
    {
        $routeParameters = array_values(request()->route()->parameters());

        // For nested routes, use the final parameter as the resource ID.
        if (count($routeParameters) > 1) {
            $id = $routeParameters[array_key_last($routeParameters)];
        }

        if (is_object($id) && method_exists($id, 'getKey')) {
            $id = $id->getKey();
        }

        if (method_exists($this->service, 'getShowRedirect')) {
            $redirect = $this->service->getShowRedirect($id);

            if ($redirect) {
                return $redirect;
            }
        }

        $model = $this->fetchResource($id);

        $this->authorize('view', $model);

        if ($this->isApiRequest()) {
            return $this->apiResponse($this->formatModelData($model));
        }

        $viewData = ['data' => $model];

        if (method_exists($this->service, 'getShowData')) {
            $viewData = array_merge($viewData, $this->service->getShowData($model));
        }

        return view($this->getBladePath(), $viewData);
    }
    // --------------------
    // STORE
    // --------------------
    public function store(Request $request)
    {
        $modelClass = $this->service->getModelInstance()::class;

        $this->authorize('create', $modelClass);

        $data = $this->getValidatedData($request);
        $resource = $this->createResource($data);

        if (!$resource) {
            return $this->apiErrorResponse(
                $this->customMessages->getMessage(
                    $this->customVariables->get('ACT_FAIL')
                ),
                500
            );
        }

        if ($this->shouldHandleConfigFile()) {
            $this->handleConfigFile($resource->toArray());
        }

        $successMessage = $this->customMessages->getMessage(
            $this->customVariables->get('CR_SUCC')
        );

        return $this->isApiRequest()
            ? $this->apiResponse($this->formatModelData($resource), 200, $successMessage)
            : $this->generateResponse($resource->toArray(), $successMessage);
    }

    // --------------------
    // UPDATE
    // --------------------
    public function update(Request $request)
    {
        $id = (int) $request->route('id');
        $model = $this->service->findById($id);

        $this->authorize('update', $model);

        $data = $this->getValidatedData($request);
        $updated = $this->updateResource($model, $data);

        if ($this->shouldHandleConfigFile()) {
            $oldName = $model->name;
            if ($oldName !== $updated->name) {
                $this->removeConfigFileKey($oldName);
                $this->handleConfigFile($updated->toArray());
            }
        }

        $successMessage = $this->customMessages->getMessage($this->customVariables->get('UD_SUCC'));

        return $this->isApiRequest()
            ? $this->apiResponse($this->formatModelData($updated), 200, $successMessage)
            : $this->generateResponse($updated->toArray(), $successMessage);
    }

    // --------------------
    // DESTROY
    // --------------------
    public function destroy(Request $request)
    {
        $id = (int) $request->route('id');
        $model = $this->fetchResource($id);

        $this->authorize('delete', $model);

        $this->destroyResource($id);

        if ($this->shouldHandleConfigFile()) {
            $this->removeConfigFileKey($model->name);
        }

        $successMessage = $this->customMessages->getMessage($this->customVariables->get('DE_SUCC'));

        return $this->isApiRequest()
            ? $this->apiResponse([], 200, $successMessage)
            : $this->generateResponse([], $successMessage);
    }

    // --------------------
    // Helper: Format Models to Arrays Recursively
    // --------------------
    protected function formatModelData($items)
    {
        if ($items instanceof Collection) {
            return $items->map(fn($item) => $this->formatModelData($item))->all();
        } elseif ($items instanceof Model) {
            return $items->toArray();
        } elseif (is_array($items)) {
            return array_map(fn($item) => $this->formatModelData($item), $items);
        }

        return $items;
    }
}
