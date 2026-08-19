<?php
session_start();

require '../db.php';

date_default_timezone_set('Asia/Colombo');

/* =========================================================
   ADMIN LOGIN
========================================================= */

if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {

    header("Location: ../login.php");

    exit;

}


/* =========================================================
   VALIDATE LEASE
========================================================= */

$lease_id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if(!$lease_id){

    header("Location: leases.php");

    exit;

}


/* =========================================================
   START TRANSACTION
========================================================= */

$conn->begin_transaction();

try{


$stmt = $conn->prepare("

SELECT

id,

resident_id,

unit_id,

status

FROM leases

WHERE id=?

LIMIT 1

FOR UPDATE

");

$stmt->bind_param(
"i",
$lease_id
);

$stmt->execute();

$result = $stmt->get_result();

if($result->num_rows==0){

throw new Exception("Lease not found.");

}

$lease = $result->fetch_assoc();

$stmt->close();


if($lease['status']!="active"){

throw new Exception("Only active leases can be completed.");

}

$resident_id=(int)$lease['resident_id'];

$unit_id=(int)$lease['unit_id'];

$completed_at=date("Y-m-d H:i:s");

/* =========================================================
   COMPLETE LEASE
========================================================= */

$stmtComplete = $conn->prepare("

UPDATE leases

SET

status='completed',

completed_at=?

WHERE id=?

AND status='active'

");

$stmtComplete->bind_param(

"si",

$completed_at,

$lease_id

);

if(!$stmtComplete->execute()){

throw new Exception("Unable to complete lease.");

}

$stmtComplete->close();


/* =========================================================
   MAKE UNIT AVAILABLE
========================================================= */

$stmtUnit = $conn->prepare("

UPDATE units

SET

status='available'

WHERE id=?

");

$stmtUnit->bind_param(

"i",

$unit_id

);

if(!$stmtUnit->execute()){

throw new Exception("Unable to update unit.");

}

$stmtUnit->close();


/* =========================================================
   REMOVE RESIDENT UNIT
========================================================= */

$stmtResident = $conn->prepare("

UPDATE users

SET

unit_id=NULL,

moving_date=NULL

WHERE id=?

");

$stmtResident->bind_param(

"i",

$resident_id

);

if(!$stmtResident->execute()){

throw new Exception("Unable to update resident.");

}

$stmtResident->close();

/* =========================================================
   CREATE RESIDENT NOTIFICATION
========================================================= */

$message =
"Your lease has been completed successfully. Thank you for choosing Apartment Hub.";

$type = "lease";

$stmtNotification = $conn->prepare("

INSERT INTO notifications
(
    user_id,
    message,
    type,
    is_read
)

VALUES
(
    ?,
    ?,
    ?,
    0
)

");

if(!$stmtNotification){

    throw new Exception(
        "Unable to create notification."
    );

}

$stmtNotification->bind_param(

"iss",

$resident_id,

$message,

$type

);

if(!$stmtNotification->execute()){

    $stmtNotification->close();

    throw new Exception(
        "Notification failed."
    );

}

$stmtNotification->close();


/* =========================================================
   CLOSE PENDING RENTS
========================================================= */

$stmtRent = $conn->prepare("

UPDATE rents

SET status='completed'

WHERE lease_id=?

AND status='pending'

");

$stmtRent->bind_param(

"i",

$lease_id

);

$stmtRent->execute();

$stmtRent->close();


/* =========================================================
   COMMIT TRANSACTION
========================================================= */

$conn->commit();


/* =========================================================
   SUCCESS
========================================================= */

header(

"Location: leases.php?completed=1"

);

exit;

}
catch(Throwable $e){

$conn->rollback();

error_log(

"Complete Lease Error : "

. $e->getMessage()

);

header(

"Location: leases.php?error=complete_failed"

);

exit;

}

