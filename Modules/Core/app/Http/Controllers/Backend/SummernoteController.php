<?php

namespace Modules\Core\Http\Controllers\Backend;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Modules\Core\Http\Controllers\BackendController;
use Modules\Language\Repositories\LanguageRepository;

class SummernoteController extends BackendController
{
    public function __construct()
    {
        $this->languageRepository = app(LanguageRepository::class);
    }

    public function imageUpload(Request $request)
    {
        try {
            // The file lands in the public storage folder, so only real images are accepted:
            // `image` checks the file's content, `mimes` its extension. SVG is left out because it can carry script.
            $validator = Validator::make($request->all(), [
                'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,gif,webp,bmp', 'max:10240'],
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'type' => 'error',
                    'message' => $validator->errors()->first('image'),
                ], 422);
            }

            if ($request->file('image')) {
                $imageUploadParams = [
                    'module_name' => \Config::get('core.summernote_temp_folder_name'),
                    'dbfield' => 'image',
                ];
                $uploadData = $this->languageRepository->setUploadParams($imageUploadParams)->uploadFile($request);
                $imagePath = '/storage/'.\Config::get('core.summernote_temp_folder_name').'/'.$uploadData['image'];

                return response()->json([
                    'type' => 'sucess',
                    'imagePath' => $imagePath,
                ]);
            }

            return response()->json([
                'type' => 'error',
                'message' => 'image is not upload.',
            ]);
        } catch (\Throwable $e) {
            Log::error($e);

            return response()->json([
                'type' => 'error',
                'message' => trans('core::core.messages.unexpected_error'),
            ], 500);
        }
    }
}
