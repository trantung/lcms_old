<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Create new table for course-course_type many-to-many relationship
        Schema::create('course_course_types', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('moodle_course_id');
            $table->unsignedBigInteger('course_type_id');
            $table->timestamps();
            
            $table->unique(['moodle_course_id', 'course_type_id']);
            $table->foreign('course_type_id')->references('id')->on('course_types')->onDelete('cascade');
            $table->index(['moodle_course_id', 'course_type_id']);
        });
        
        // Migrate existing data from course_extensions to new table
        $this->migrateExistingData();
        
        // Remove the old type_course column from course_extensions
        Schema::table('course_extensions', function (Blueprint $table) {
            $table->dropColumn('type_course');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Add back the type_course column
        Schema::table('course_extensions', function (Blueprint $table) {
            $table->integer('type_course')->default(0)->comment('0: IELTS Cơ bản, 1: IELTS Trung cấp, 2: IELTS Nâng cao');
        });
        
        // Migrate data back
        $this->migrateDataBack();
        
        // Drop the new table
        Schema::dropIfExists('course_course_types');
    }
    
    /**
     * Migrate existing data from course_extensions to course_course_types
     */
    private function migrateExistingData()
    {
        $extensions = DB::table('course_extensions')->get();
        
        foreach ($extensions as $extension) {
            // Map old type_course values to new course_type IDs
            $courseTypeId = $this->mapOldTypeToNewId($extension->type_course);
            
            if ($courseTypeId) {
                DB::table('course_course_types')->insert([
                    'moodle_course_id' => $extension->moodle_course_id,
                    'course_type_id' => $courseTypeId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
    
    /**
     * Migrate data back from course_course_types to course_extensions
     */
    private function migrateDataBack()
    {
        $courseTypes = DB::table('course_course_types')
            ->join('course_types', 'course_course_types.course_type_id', '=', 'course_types.id')
            ->select('course_course_types.moodle_course_id', 'course_types.code')
            ->get();
        
        foreach ($courseTypes as $courseType) {
            $oldTypeValue = $this->mapNewCodeToOldType($courseType->code);
            
            DB::table('course_extensions')
                ->where('moodle_course_id', $courseType->moodle_course_id)
                ->update(['type_course' => $oldTypeValue]);
        }
    }
    
    /**
     * Map old type_course values to new course_type IDs
     */
    private function mapOldTypeToNewId($oldType)
    {
        $mapping = [
            0 => 'IELTS_BASIC',
            1 => 'IELTS_INTERMEDIATE', 
            2 => 'IELTS_ADVANCED'
        ];
        
        if (isset($mapping[$oldType])) {
            $courseType = DB::table('course_types')
                ->where('code', $mapping[$oldType])
                ->first();
            
            return $courseType ? $courseType->id : null;
        }
        
        return null;
    }
    
    /**
     * Map new course_type codes to old type_course values
     */
    private function mapNewCodeToOldType($code)
    {
        $mapping = [
            'IELTS_BASIC' => 0,
            'IELTS_INTERMEDIATE' => 1,
            'IELTS_ADVANCED' => 2
        ];
        
        return $mapping[$code] ?? 0;
    }
};