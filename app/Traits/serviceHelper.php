<?php

namespace App\Traits;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

trait serviceHelper
{
    protected function fetchResource($id)
    {
        if (method_exists($this->service, 'findByRouteParameter')) {
            return $this->service->findByRouteParameter($id);
        }

        return $this->service->findById((int) $id);
    }


    protected function getValidatedData(Request $request)
    {
        // dd($request->all());
        $requestClass = $this->resolveRequestClass();
        // dd($requestClass);
        if (!class_exists($requestClass)) {
            throw new \LogicException("Missing FormRequest: $requestClass");
        }

        return app($requestClass)->validated();
    }
    protected function getResource(): string
    {
        $routeName = request()->route()->getName();
        return explode('.', $routeName)[1];
    }

    protected function createResource(array $data)
    {
        return $this->service->create($data);
    }

    protected function updateResource($model, array $data)
    {
        return $this->service->update($model->id, $data);
    }


    protected function destroyResource($id)
    {
        $this->service->delete((int) $id);
    }

    protected function resolveRequestClass(): string
    {
        $serviceName = str_contains($this->bladeFolder, '.') && $this->service
            ? class_basename($this->service)
            : $this->bladeFolder;

        $resourceName = str_ends_with($serviceName, 'Service')
            ? substr($serviceName, 0, -7)
            : $serviceName;

        $requestName = Str::studly(Str::singular($resourceName));

        return 'App\\Http\\Requests\\' . $requestName . 'Request';
    }
}
