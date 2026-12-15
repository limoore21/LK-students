<?php
namespace Tests\Unit\Journal;

use App\Http\Requests\Journal\StoreDocumentRequest;
use App\Models\Journal\Status;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class StoreDocumentRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Status::create([
            'code' => 'Б',
            'name' => 'Болезнь',
            'is_excused' => true,
        ]);
    }

    private function rules(): array
    {
        return (new StoreDocumentRequest())->rules();
    }

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'status_id' => Status::firstOrFail()->id,
            'file' => UploadedFile::fake()->create('spravka.pdf', 100, 'application/pdf'),
            'date_from' => '2026-12-07',
            'date_to' => '2026-12-09',
        ], $overrides);
    }

    private function validate(array $data)
    {
        return Validator::make($data, $this->rules());
    }

    public function test_valid_data_passes_validation(): void
    {
        $validator = $this->validate($this->validData());

        $this->assertTrue($validator->passes());
    }

    public function test_file_with_forbidden_format_is_rejected(): void
    {
        $validator = $this->validate($this->validData([
            'file' => UploadedFile::fake()->create('spravka.txt', 10, 'text/plain'),
        ]));

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('file'));
    }

    public function test_file_larger_than_5_mb_is_rejected(): void
    {
        $validator = $this->validate($this->validData([
            'file' => UploadedFile::fake()->create('big.pdf', 6000, 'application/pdf'),
        ]));

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('file'));
    }

    public function test_date_to_earlier_than_date_from_is_rejected(): void
    {
        $validator = $this->validate($this->validData([
            'date_from' => '2026-12-09',
            'date_to' => '2026-12-07',
        ]));

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('date_to'));
    }

    public function test_same_date_for_from_and_to_is_allowed(): void
    {
        $validator = $this->validate($this->validData([
            'date_from' => '2026-12-07',
            'date_to' => '2026-12-07',
        ]));

        $this->assertTrue($validator->passes());
    }

    public function test_missing_file_is_rejected(): void
    {
        $data = $this->validData();
        unset($data['file']);

        $validator = $this->validate($data);

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('file'));
    }

    public function test_missing_status_is_rejected(): void
    {
        $data = $this->validData();
        unset($data['status_id']);

        $validator = $this->validate($data);

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('status_id'));
    }

    public function test_nonexistent_status_is_rejected(): void
    {
        $validator = $this->validate($this->validData([
            'status_id' => 999999,
        ]));

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('status_id'));
    }
}