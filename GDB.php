<?php
require_once("db_conf.php");

// TEST CONSTANTE !!!
//DEFINE('UCTAXI_ADDRESS', '192.168.1.117');


class GDB extends mysqli{
	
	const ERR_OK = '0';

	protected $_result = "";
	protected $_err = "";
        protected $_num_rows = 0;


	function __construct() 
	{   
		parent::__construct(DB_SERVER, DB_USER, DB_PASS, DB_NAME);
		if (mysqli_connect_error()) {
		    die('Connect Error (' . mysqli_connect_errno() . ') '
			    . mysqli_connect_error());
		}
		/*  -- druga verzija provere konekcije sa exceptionom na kraju
		if (mysqli_connect_errno()) {
		    throw new Exception('Connect failed: ' . mysqli_connect_error());
		}*/
		parent::set_charset("utf8");
	}

	public function __destruct()
	{
		//parent::close();
	}

	public function hasError()
	{
		if($this->_err === ""){
		  return FALSE;
		}else{
		  return TRUE;
		}
	}

	public function getResult()
	{
		return $this->_result;
	}

	public function getNumRows()
	{
		return $this->_num_rows;
	}

	public function getError()
	{
		return '{"err":"' . $this->_err . '"}';
	}

	public function getErrorMsg()
	{
		return $this->_err;
	}

	// only for sqls which expect result data (SELECT)
	public function selectRaw( $query )
	{
	    $this->clear(); //u must call this before any DB methods
	    if( !($result = $this->query($query) ) ){		    
			$this->_err = $this->error ." [".$this->errno."]\n SQL: " . $query ;
	    }else{	
			$this->_result = $result;
			$this->_num_rows = $result->num_rows;
	    }
	}

	// only for sqls which expect result data (SELECT)
	public function select( $query )
	{
	    $this->clear(); //u must call this before any DB methods
	    if( !($result = $this->query($query) ) ){		    
			$this->_err = $this->error ." [".$this->errno."]\n SQL: " . $query ;
	    }else{	
			$this->_num_rows = $result->num_rows;
			$data = array();
			while($row = $result->fetch_object()){
		    	$data[] = $row;
			}
			$this->_result = $data;
	    }
	}

	// only for sqls which not expect result data (INSERT,UPDATE,DELETE)
	public function execute( $query )
	{
	    $this->clear(); //u must call this before any DB methods
	    if( !($result = $this->query($query)) ){		    
			$this->_err = $this->error ." [".$this->errno."]\n SQL: " . $query ;
	    }else{	
			$this->_result = $result;
	    }

	}

	// if we get deadlock we will retry for given number of times, and with given pause between attempts
	public function executeWithRetry( $query, $pause_milisec=10 , $retry_count = 4 )
	{
	    do{
		$this->clear(); //u must call this before any DB methods
		if( !($result = $this->query($query)) ){
		    $this->_err = $this->error ." [".$this->errno."](r#: $retry_count)\n SQL: " . $query ;
		    if( ($this->errno==DBERR_DEADLOCK) ){
				usleep($pause_milisec*1000);
				$retry_count = $retry_count -1;			
		    }else{
				break; //neki drugi error
		    }
		}else{
		    $this->_result = $result;
		    break; //all OK
		}
	    }while($retry_count>=0);

	}

	// execute array of sqls in transaction and if any fail rollback db and return false
	// u can get errror with getError method, if all succes return true, getResult no have meaning 
	public function executeTransaction( $sqls )
	{
	    $this->clear(); //u must call this before any DB methods
	    $this->autocommit(false); //begin_transaction(); treba nam php 5.5+ za ovo
	    $rez = true;
	    foreach($sqls as $query){
		if( !($result = $this->query($query)) ){		    
		    $this->_err = $this->error ." [".$this->errno."]\n SQL: " . $query ;
		    $rez = false;
		    break;
		}
	    }
	    if($rez === true){
		$this->commit();
	    }else{
		$this->rollback();
	    }
	    $this->autocommit(true); //begin_transaction(); treba nam php 5.5+ za ovo
	    return $rez;
	}

	// only after insert in table with autoincrement primary key
	public function getInsertID()
	{
	    return $this->insert_id;
	}


	// call this before any DB operation
	protected function clear()
	{
	    $this->_err = ""; 
	    $this->_result = "";
	}


	public function getAffectedRows()
	{
	    return $this->affected_rows;
	}

	public function getToken($imei)
	{
		$this->clear(); //u must call this before any DB methods
		$rez = "";
		$query = "SELECT hash FROM tbl_token WHERE id_oper = (SELECT operater_id FROM oper WHERE imei = '$imei') ORDER BY id DESC LIMIT 1";
		$this->select($query);
		if( !$this->hasError() ){
			$rezultat =  $this->getResult();		
			foreach ($rezultat as $key) {
  				$rez=$key->hash;
			}
		}
		return $rez;
	}
	
	public function updateToken($imei)
	{
		$this->clear();
		$query = "UPDATE tbl_token SET vreme = NOW() WHERE id_oper = (SELECT operater_id FROM oper WHERE imei = '$imei')";
  		$this->execute($query);
		//we ignore errors here
	}

	public function getOperIDfromIMEI($IMEI)
	{
	    $this -> clear(); // must call this before any DB methods
	    $query = "SELECT operater_id FROM oper WHERE imei = '$IMEI'";

		$this->select($query);
		if(!$this->hasError()){
			$events = $this->getResult();
			if(empty($events))
				return 0;
			foreach($events as $row){
				$operater_id[] = $row->operater_id;
			}
			return $operater_id[0];
		}
		else
		{
		  return 0;
		}
	}	

}

?>
