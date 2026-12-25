<?php

namespace App\Http\Controllers\front;

use App\Http\Controllers\Controller;
use App\Models\PatientRegister;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;

class PatientRegisterCheckController extends Controller
{
    public function index()
    {
        return view('pages.front.check-patient-register.index');
    }

    public function check(Request $request)
    {
        $this->validate($request, [
            'register_number' => 'required|string|max:255',
        ]);

        $patientRegister = PatientRegister::where('register_number', $request->register_number)->first();

        if ($patientRegister) {
            // return 'ada ' . $patientRegister->register_number;
            return redirect()->route('check-patient-register.show', $request->register_number);
        }

        return redirect()->route('check-patient-register.index')->with('data', 'Nomor Registrasi tidak ditemukan!');
    }

    public function show($registerNumber)
    {
        $patientRegister = PatientRegister::where('register_number', $registerNumber)->first();
        if (!$patientRegister) {
            return redirect()->route('check-patient-register.index')->with('data', 'Nomor Registrasi tidak ditemukan!');
        }

        $link = route('check-patient-register.show', $patientRegister->register_number);
        $qrWriter = new Writer(new ImageRenderer(new RendererStyle(300, 0), new SvgImageBackEnd()));

        return view('pages.front.check-patient-register.show', [
            'data' => $patientRegister,
            'link' => $link,
            'qr_code' => $qrWriter->writeString($link),
        ]);
    }
}
