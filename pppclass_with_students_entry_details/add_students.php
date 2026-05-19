<?php


class Student
{
    public $id;
    public $name;
    public $batch;
    // private $file_path = "student.csv";

 public function entry($id, $name, $batch)
 {   
    $file = fopen("student.csv", "a+");
    fputcsv($file, [$id, $name, $batch]);
    fclose($file);

     return "
            <p style='color:green;'>Added new student successfully</p>
            <p>
                ID: {$id}<br>
                Name: {$name}<br>
                Batch: {$batch}
            </p>";
 }
}
$student = new Student;




if (isset($_POST["submit"])) {
    $id = isset($_POST["id"]) ? $_POST["id"] : "";
    $name = isset($_POST["name"]) ? $_POST["name"] : "";
    $batch = isset($_POST["batch"]) ? $_POST["batch"] : "";

    if (!empty($id) && !empty($name) && !empty($batch)){
        $msg = $student -> entry($id,$name,$batch);
    
   } else {
    $msg = "Please fill all the fields";
   }
}


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add</title>
</head>
<body>

     <nav>
        <a href="add_students.php">Add Students</a> |
        <a href="find_students.php">Find Students</a> |
        <a href="students_list.php">List of Students</a>
    </nav>


    <form action="" method= "POST">
    <h3>Add Students :</h3>

    <label for="id">ID</label> <br>
    <input type="text" name="id" id="id"> <br> <br>

    <label for="name">Name</label> <br>
    <input type="text"  name="name" id="name"> <br> <br>

    <label for="batch">Batch</label> <br>
    <input type="text"  name="batch" id="batch"> <br> <br>


    <button type="submit" name="submit" >Save</button>

    </form>

    <P><?= $msg ?? ""; ?> </P>
   
</body>
</html>