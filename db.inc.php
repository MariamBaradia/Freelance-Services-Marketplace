<?php
    
        define('DBNAME',"freelance_marketplace");
        define('DBUSER',"proj1230663");
        define('DBPASS',"pass1230663");
        define('DBHOST', "localhost");
        define('DBCONNSTRING', "mysql:host=".DBHOST .";dbname=".DBNAME);

    function createConnection(){

        try{
            $pdo = new PDO(DBCONNSTRING, DBUSER, DBPASS);
            $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

            return $pdo;
        }catch(PDOException $e){
            echo $e;
        }
    }

?>