<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use App\Core\CoreEngine;

class MediaService extends CoreEngine
{
    protected $elements;
    protected $currentDisk;
    protected $disk;

    /**
     * Constructor.
     *
     * @return void
     *-----------------------------------------------------------------------*/
    public function __construct()
    {
        $this->currentDisk = config('filesystems.default', 'public-media-storage');
        $this->disk = \YesFileStorage::on($this->currentDisk);
        $this->elements = config('yes-file-storage.element_config');
    }
    /**
     * Upload temp media.
     */
    public function uploadTempMedia(array $data): array
    {
        try {
            if (!isset($data['file'])) {
                return [
                    'success' => false,
                    'message' => 'No file provided',
                    'status' => 400,
                ];
            }

            $file = $data['file'];
            $path = $file->store('temp', 'public');

            return [
                'success' => true,
                'data' => [
                    'path' => $path,
                    'url' => Storage::url($path),
                    'filename' => $file->getClientOriginalName(),
                ],
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Upload failed: ' . $e->getMessage(),
                'status' => 500,
            ];
        }
    }

    /**
     * Upload logo.
     */
    public function uploadLogo(array $data): array
    {
        try {
            if (!isset($data['file'])) {
                return [
                    'success' => false,
                    'message' => 'No logo file provided',
                    'status' => 400,
                ];
            }

            $file = $data['file'];
            $path = $file->store('logos', 'public');

            return [
                'success' => true,
                'data' => [
                    'path' => $path,
                    'url' => Storage::url($path),
                ],
                'message' => 'Logo uploaded successfully',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Logo upload failed: ' . $e->getMessage(),
                'status' => 500,
            ];
        }
    }

    /**
     * Upload dark theme logo.
     */
    public function uploadDarkThemeLogo(array $data): array
    {
        try {
            if (!isset($data['file'])) {
                return [
                    'success' => false,
                    'message' => 'No logo file provided',
                    'status' => 400,
                ];
            }

            $file = $data['file'];
            $path = $file->store('logos/dark', 'public');

            return [
                'success' => true,
                'data' => [
                    'path' => $path,
                    'url' => Storage::url($path),
                ],
                'message' => 'Dark theme logo uploaded successfully',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Logo upload failed: ' . $e->getMessage(),
                'status' => 500,
            ];
        }
    }

    /**
     * Upload small logo.
     */
    public function uploadSmallLogo(array $data): array
    {
        try {
            if (!isset($data['file'])) {
                return [
                    'success' => false,
                    'message' => 'No logo file provided',
                    'status' => 400,
                ];
            }

            $file = $data['file'];
            $path = $file->store('logos/small', 'public');

            return [
                'success' => true,
                'data' => [
                    'path' => $path,
                    'url' => Storage::url($path),
                ],
                'message' => 'Small logo uploaded successfully',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Logo upload failed: ' . $e->getMessage(),
                'status' => 500,
            ];
        }
    }

    /**
     * Upload dark theme small logo.
     */
    public function uploadDarkThemeSmallLogo(array $data): array
    {
        try {
            if (!isset($data['file'])) {
                return [
                    'success' => false,
                    'message' => 'No logo file provided',
                    'status' => 400,
                ];
            }

            $file = $data['file'];
            $path = $file->store('logos/small/dark', 'public');

            return [
                'success' => true,
                'data' => [
                    'path' => $path,
                    'url' => Storage::url($path),
                ],
                'message' => 'Dark theme small logo uploaded successfully',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Logo upload failed: ' . $e->getMessage(),
                'status' => 500,
            ];
        }
    }

    /**
     * Upload favicon.
     */
    public function uploadFavicon(array $data): array
    {
        try {
            if (!isset($data['file'])) {
                return [
                    'success' => false,
                    'message' => 'No favicon file provided',
                    'status' => 400,
                ];
            }

            $file = $data['file'];
            $path = $file->store('favicons', 'public');

            return [
                'success' => true,
                'data' => [
                    'path' => $path,
                    'url' => Storage::url($path),
                ],
                'message' => 'Favicon uploaded successfully',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Favicon upload failed: ' . $e->getMessage(),
                'status' => 500,
            ];
        }
    }

    /**
     * Upload dark theme favicon.
     */
    public function uploadDarkThemeFavicon(array $data): array
    {
        try {
            if (!isset($data['file'])) {
                return [
                    'success' => false,
                    'message' => 'No favicon file provided',
                    'status' => 400,
                ];
            }

            $file = $data['file'];
            $path = $file->store('favicons/dark', 'public');

            return [
                'success' => true,
                'data' => [
                    'path' => $path,
                    'url' => Storage::url($path),
                ],
                'message' => 'Dark theme favicon uploaded successfully',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Favicon upload failed: ' . $e->getMessage(),
                'status' => 500,
            ];
        }
    }

    /**
     * Upload vendor media.
     */
    public function vendorUpload(array $data): array
    {
        try {
            $item = $data['item'] ?? 'general';
            $file = $data['file'];

            $path = $file->store("vendor/{$item}", 'public');

            return [
                'success' => true,
                'data' => [
                    'path' => $path,
                    'url' => Storage::url($path),
                    'filename' => $file->getClientOriginalName(),
                ],
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Upload failed: ' . $e->getMessage(),
                'status' => 500,
            ];
        }
    }

    /**
     * Process WhatsApp Media Upload - Used by BotReplyService
     *
     * @return EngineResponse
     *---------------------------------------------------------------- */
    public function whatsappMediaUploadProcess($inputFile, $requestFor)
    {
        $uploadedFileOnLocalServer = $this->processUploadFileOnLocalServer($inputFile, $requestFor);

        if ($uploadedFileOnLocalServer['reaction_code'] == 1) {
            $fileName = $uploadedFileOnLocalServer['data']['fileName'];
            $itemImageFolderPath = getPathByKey($requestFor, ['{_uid}' => getVendorUid()]);

            return $this->resizeImageAndUpload($itemImageFolderPath, $fileName);
        }

        return $uploadedFileOnLocalServer;
    }

    /**
     * Process Upload Translation File - Used by TranslationService
     *
     * @return array
     *---------------------------------------------------------------- */
    public function processUploadTranslationFile($inputFile, $requestFor)
    {
        $logoFolderPath = getPathByKey('language_file');
        $this->disk = \YesFileStorage::on('local');
        $uploadResult = $this->processUpload($inputFile, $logoFolderPath, $requestFor);
        $this->disk = \YesFileStorage::on($this->currentDisk);

        return $uploadResult;
    }
}