<?php

namespace Tests\Unit;

use App\EmailTemplate;
use Tests\TestCase;

class EmailTemplateTest extends TestCase
{
    
    /**
     * test that content is successfully parsed
     * 
     * @test
     *
     * @return void
     */
    public function parseContent_success_contentParsed()
    {
        // arrange
        $template = new EmailTemplate();
        $template->content = "Hi {{lastname}}, {{firstname}}";

        $data = [
            'firstname' => 'John',
            'lastname'  => 'Doe'
        ];

        $expected = [
            'errorMessage' => null,
            'data' => 'Hi Doe, John',
        ];

        // act
        $actual = $template->parse($data);

        // assert
        $this->assertEquals($expected, $actual);
    }

    /**
     * test that exception is thrown when content cannot be parsed
     * 
     * @test
     *
     * @return void
     */
    public function nonExistentShortCode_failure_parseErrorMessage() {
        
        // arrange
        $template = new EmailTemplate;
        $template->id = 1;
        $template->content = "Hi {{nonExistentVariable}}";

        $data = [
            'firstname' => 'John',
            'lastname'  => 'Doe'
        ];

        // act
        $response = $template->parse($data);

        $expected = [
            "errorMessage" => "invalid or no data for shortcode {{nonExistentVariable}}",
            "data" => null
        ];

        $this->assertEquals($expected, $response);
    }
}
