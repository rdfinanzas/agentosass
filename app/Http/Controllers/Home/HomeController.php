<?php

namespace App\Http\Controllers\Home;

use App\Http\Controllers\Controller;
use App\Services\HomeService;
use App\Services\PageService;
use App\Services\WhatsAppServiceService;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Logo\Logo;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Label\Label;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\ErrorCorrectionLevel;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    protected $homeService;
    protected $pageService;
    protected $whatsAppServiceService;
    protected $contactService;

    public function __construct(
        HomeService $homeService,
        PageService $pageService,
        WhatsAppServiceService $whatsAppServiceService
    ) {
        $this->homeService = $homeService;
        $this->pageService = $pageService;
        $this->whatsAppServiceService = $whatsAppServiceService;
    }

    /**
     * Show home page.
     */
    public function homePageView()
    {
        if (getAppSettings('other_home_page_url') and (trim(getAppSettings('other_home_page_url'), '/') != trim(url()->current(), '/'))) {
            return redirect()->away(getAppSettings('other_home_page_url'));
        }
        
        return view(getAppSettings('current_home_page_view') ?: 'welcome');
    }

    /**
     * Contact form view.
     */
    public function contactForm()
    {
        return view('contact.contact', [], [
            'compress_page' => false
        ]);
    }

    /**
     * Process contact form.
     */
    public function contactProcess(Request $request)
    {
        $request->validate([
            'email' => 'required|email' . (getAppSettings('disallow_disposable_emails') ? '|indisposable' : ''),
            'full_name' => 'required|min:2|max:100',
            'subject' => 'required|min:2|max:100',
            'message' => 'required|min:5',
        ]);

        $processReaction = $this->homeService->processContactEmail($request->all());

        if ($processReaction['success']) {
            return redirect()
                ->route('user.contact.form')
                ->with([
                    'success' => 'true',
                    'message' => __tr('Thank you for contacting us, your request has been submitted successfully, we will get back to you soon.'),
                ]);
        }

        return back()
            ->with([
                'error' => 'true',
                'message' => $processReaction['message'] ?? __tr('Something went wrong.'),
            ]);
    }

    /**
     * Compiled JS file from server mostly contains the translated words/sentences for the javascript
     *
     * @return view
     */
    public function serverCompiledJs()
    {
        return response()->view('server-compiled-js')->header('Content-Type', 'text/javascript');
    }

    /**
     * No active plan page.
     */
    public function noActivePlan()
    {
        return response()->view('errors.no-active-plan');
    }

    /**
     * View terms and policies.
     */
    public function viewTermsAndPolicies($contentName)
    {
        $validItems = [
            'user_terms' => __tr('User terms'),
            'vendor_terms' => __tr('Vendor terms'),
            'privacy_policy' => __tr('Privacy Policy'),
        ];

        abort_if(!array_key_exists($contentName, $validItems), 404);

        return response()->view('terms-policies', [
            'contentName' => $contentName,
            'validItems' => $validItems,
        ]);
    }

    /**
     * Google Sheets integration guide.
     */
    public function googleSheetsGuide()
    {
        return view('docs.google-sheets-guide');
    }

    /**
     * Generate WhatsApp QR code.
     */
    public function generateWhatsAppQR($vendorUid = null, $phoneNumber = null)
    {
        if (!$vendorUid or !$phoneNumber) {
            return null;
        }
        $this->generateUrlQR("https://wa.me/{$phoneNumber}", true);
    }

    /**
     * Generate URL QR code.
     */
    public function generateUrlQR($upiAddress, $logo = null)
    {
        $writer = new PngWriter();
        $qrCode = QrCode::create($upiAddress)
            ->setEncoding(new Encoding('UTF-8'))
            ->setErrorCorrectionLevel(ErrorCorrectionLevel::Low)
            ->setSize(300)
            ->setMargin(10)
            ->setRoundBlockSizeMode(RoundBlockSizeMode::Margin)
            ->setForegroundColor(new Color(0, 0, 0))
            ->setBackgroundColor(new Color(255, 255, 255));
            
        if ($logo) {
            $logo = Logo::create(public_path('imgs/Digital_Glyph_Green.png'))
                ->setResizeToWidth(50)
                ->setPunchoutBackground(true);
        }

        $label = Label::create(__tr(''))->setTextColor(new Color(255, 0, 0));
        $result = $writer->write($qrCode, $logo ?? null, $label);

        header('Content-Type: ' . $result->getMimeType());
        echo $result->getString();
        exit;
    }

    /**
     * Generate UPI payment URL QR code.
     */
    public function generateUpiPaymentUrl(Request $request)
    {
        $this->generateUrlQR(base64_decode($request->url));
    }

    /**
     * Preview page.
     */
    public function previewPage($pageUid, $title)
    {
        $processReaction = $this->pageService->previewPage($pageUid);

        return view('page.preview', $processReaction['data'], [
            'compress_page' => false,
        ]);
    }

    /**
     * Custom styles.
     */
    public function customStyles()
    {
        return response()->view('custom-styles')->header('Content-Type', 'text/css');
    }

    /**
     * Register number for demo.
     */
    public function registerNumberForDemo(Request $request)
    {
        $request->validate([
            'demo_phone_numbers' => ['required'],
        ]);
        
        $demoTemplateUid = config('__misc.demo_template_uid');
        $request->merge(['template_uid' => $demoTemplateUid]);

        $numbers = array_unique(array_filter(explode(',', $request->demo_phone_numbers)));
        $collectedNumbers = [];
        
        if ($numbers) {
            foreach ($numbers as $phoneNumber) {
                abort_if(!is_numeric($phoneNumber), 400, __tr('It should be number'));
                $numLength = strlen((string) $phoneNumber);
                abort_if(($numLength < 9), 400, __tr('It should be minimum of 9 digits'));

                $phoneNumber = cleanDisplayPhoneNumber($phoneNumber);
                $collectedNumbers[] = $phoneNumber;

                $contactUid = null;

                $contactExists = $this->contactService->getContactByWaId($phoneNumber);

                if (empty($contactExists)) {
                    $contact = $this->contactService->storeContact([
                        'phone_number' => $phoneNumber,
                    ]);
                    $contactUid = $contact['_uid'] ?? null;
                } else {
                    $contactUid = $contactExists['_uid'] ?? null;
                }
                
                if ($demoTemplateUid && $contactUid) {
                    $this->whatsAppServiceService->sendTemplateMessageProcess($request->all(), $contactUid);
                }
            }
        }
        
        session([
            '__demoAccountTestPhoneNumbers' => $collectedNumbers
        ]);

        return response()->json([
            'success' => true,
            'message' => __tr('Numbers has been registered you can now use for demo.'),
        ]);
    }

    /**
     * Show QR code for chat.
     */
    public function showQrCode(Request $request)
    {
        $qrCodeData = $this->homeService->generateQrCode($request->all());

        return $this->successResponse($qrCodeData);
    }
}
