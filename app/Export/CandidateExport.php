<?php

namespace App\Export;

use App\Models\Candidate;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Profession;
use App\Support\PakistanId;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;

class CandidateExport implements FromCollection, WithHeadings, WithStyles
{
    /** The most candidates a file of this kind can hold without running out of memory. */
    public const MOST = ['xlsx' => 10000, 'pdf' => 1000];

    /** @param \Illuminate\Database\Eloquent\Builder|null $query which candidates; all of them when left out */
    public function __construct(private $query = null)
    {
        $this->query = ($query ?? Candidate::query())->with('user', 'profession', 'education', 'experience', 'resumes');
    }

    public function collection()
    {
        return (clone $this->query)->latest()->get()->map($this->rowMaker());
    }

    /** The list as a download that is written while it is read, a thousand candidates at a time. */
    public function csv(string $name)
    {
        return response()->streamDownload(function () {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF"); // Excel reads the file as UTF-8
            fputcsv($file, $this->headings());
            $row = $this->rowMaker();
            foreach ((clone $this->query)->lazyByIdDesc(1000) as $candidate) {
                fputcsv($file, array_map(fn ($value) => $this->plain($value), $row($candidate)));
            }
            fclose($file);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** A name like "=1+1" must not run as a formula in Excel. */
    private function plain($value): string
    {
        return preg_match('/^[=@\t\r]|^[+-](?![\d ()-]+$)/', (string) $value) ? "'".$value : (string) $value;
    }

    /** @return \Closure(Candidate): array one line of the file */
    private function rowMaker(): \Closure
    {
        // new accounts start on the first row of each list; that is not the candidate's answer
        $first = [
            'profession_id' => Profession::min('id'),
            'education_id' => Education::min('id'),
            'experience_id' => Experience::min('id'),
        ];
        $picked = fn ($candidate, $relation, $key) => $candidate->$relation
            && ($candidate->profile_completed_at || $candidate->$key != $first[$key])
            ? $candidate->$relation->name : '';
        $pkTime = fn ($date) => $date ? Carbon::parse($date)->timezone('Asia/Karachi') : null;

        return fn ($candidate) => [
            'Name' => $candidate->user->name ?? '',
            'Email' => $candidate->user->email ?? '',
            'CNIC' => $candidate->user?->nic ? PakistanId::formatCnic($candidate->user->nic) : '',
            'Mobile' => $candidate->user?->phone ? PakistanId::formatPhone($candidate->user->phone) : '',
            'WhatsApp' => $candidate->whatsapp_number ? PakistanId::formatPhone($candidate->whatsapp_number) : '',
            'Gender' => $candidate->gender ? ucfirst($candidate->gender) : '',
            'Date of birth' => $candidate->birth_date ? Carbon::parse($candidate->birth_date)->format('d-m-Y') : '',
            'City / District' => $candidate->district ?: ($candidate->place ?: ''),
            'Education' => $picked($candidate, 'education', 'education_id'),
            'Experience' => $picked($candidate, 'experience', 'experience_id'),
            'Profession' => $picked($candidate, 'profession', 'profession_id'),
            'Address' => $candidate->exact_location ?: '',
            'Profile' => $candidate->profile_completed_at
                ? 'Complete ('.$pkTime($candidate->profile_completed_at)->format('d-m-Y').')'
                : 'Incomplete',
            'Registered' => $pkTime($candidate->created_at)?->format('d-m-Y h:i A') ?? '',
            'Signed up from' => $candidate->user?->signupSourceLabel() ?? '',
            'Marital status' => $candidate->marital_status ? ucfirst($candidate->marital_status) : '',
            'CV' => $candidate->resumes->first()?->file ? url($candidate->resumes->first()->file) : '',
        ];
    }

    public function headings(): array
    {
        return ['Name', 'Email', 'CNIC', 'Mobile', 'WhatsApp', 'Gender', 'Date of birth', 'City / District', 'Education', 'Experience', 'Profession', 'Address', 'Profile', 'Registered', 'Signed up from', 'Marital status', 'CV'];
    }

    public function styles($sheet)
    {
        $headerRange = 'A1:'.$sheet->getHighestColumn().'1';

        // Set background color for the header row
        $sheet
            ->getStyle($headerRange)
            ->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor(); // Yellow background color for the header row

        // Set text alignment to center for the header row
        $sheet
            ->getStyle($headerRange)
            ->getAlignment()
            ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
            ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);

        // Set the range for the entire table (adjust the range as needed)
        $tableData = 'A2:'.$sheet->getHighestColumn().$sheet->getHighestRow();

        // Set text alignment to center for the table cells
        $sheet
            ->getStyle($tableData)
            ->getAlignment()
            ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
            ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
    }
}
