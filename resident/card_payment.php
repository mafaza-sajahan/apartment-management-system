<?php
session_start();
require '../db.php';

date_default_timezone_set('Asia/Colombo');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'resident') {
    header("Location: ../login.php");
    exit;
}

$type = $_GET['type'] ?? '';
$id   = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$amount = 0;
$title  = "";

switch($type){

case "rent":

$stmt=$conn->prepare("
SELECT amount
FROM rents
WHERE id=?
");

$stmt->bind_param("i",$id);
$stmt->execute();

if($row=$stmt->get_result()->fetch_assoc()){

$amount=$row['amount'];
$title="Rent Payment";

}

break;


case "advance":

$stmt=$conn->prepare("
SELECT advance_amount
FROM bookings
WHERE id=?
");

$stmt->bind_param("i",$id);
$stmt->execute();

if($row=$stmt->get_result()->fetch_assoc()){

$amount=$row['advance_amount'];
$title="Advance Payment";

}

break;


case "utility":

$stmt=$conn->prepare("
SELECT amount
FROM utility_bills
WHERE id=?
");

$stmt->bind_param("i",$id);
$stmt->execute();

if($row=$stmt->get_result()->fetch_assoc()){

$amount=$row['amount'];
$title="Utility Bill";

}

break;

default:

header("Location: dashboard.php");
exit;

}

if($amount<=0){
die("Invalid Payment.");
}
?>
<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta
name="viewport"
content="width=device-width,initial-scale=1.0">

<title>

Apartment Hub Secure Payment

</title>

<link
href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap"
rel="stylesheet">

<link
href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
rel="stylesheet">

<link
href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
rel="stylesheet">

<style>

*{

margin:0;
padding:0;
box-sizing:border-box;
font-family:'Poppins',sans-serif;

}

body{

min-height:100vh;

display:flex;

justify-content:center;

align-items:center;

padding:60px;

background:
linear-gradient(
135deg,
#eaf5ef,
#d9eee4,
#f3faf6
);

overflow-x:hidden;

position:relative;

}

body::before{

content:"";

position:absolute;

width:450px;
height:450px;

background:#1f6b57;

opacity:.12;

border-radius:50%;

top:-150px;
left:-120px;

filter:blur(80px);

}

body::after{

content:"";

position:absolute;

width:400px;
height:400px;

background:#7fd3a4;

opacity:.18;

border-radius:50%;

bottom:-120px;
right:-120px;

filter:blur(80px);

}

.wrapper{

width:1200px;

max-width:100%;

display:grid;

grid-template-columns:430px 1fr;

gap:35px;

align-items:start;

position:relative;

z-index:10;



}

.leftPanel{

background:rgba(255,255,255,.25);
backdrop-filter:blur(18px);
border-radius:30px;
padding:35px;
box-shadow:0 25px 60px rgba(0,0,0,.15);

height:fit-content;

align-self:start;



}

.rightPanel{

background:#fff;

border-radius:30px;

padding:45px;

box-shadow:

0 25px 60px rgba(0,0,0,.10);

}

.creditCard{

height:255px;

border-radius:26px;

padding:30px;

background:

linear-gradient(
135deg,
#0d3d31,
#1f6b57,
#3b9b7b
);

position:relative;

overflow:hidden;

color:#fff;

box-shadow:

0 20px 45px rgba(0,0,0,.30);

}

.creditCard::before{

content:"";

position:absolute;

width:260px;
height:260px;

background:
rgba(255,255,255,.08);

border-radius:50%;

right:-90px;
top:-90px;

}

.creditCard::after{

content:"";

position:absolute;

width:220px;
height:220px;

background:
rgba(255,255,255,.05);

border-radius:50%;

left:-80px;
bottom:-80px;

}

.bank{

font-size:28px;

font-weight:700;

letter-spacing:.5px;

position:relative;

z-index:5;

}

.logo{

font-size:30px;

font-weight:800;

letter-spacing:1px;

text-shadow:0 3px 10px rgba(0,0,0,.3);


}


.chip{

width:72px;
height:54px;

margin-top:35px;

border-radius:12px;

background:
linear-gradient(
135deg,
#f7d774,
#d7a625,
#f9e08a
);

position:relative;

overflow:hidden;

box-shadow:
inset 0 0 8px rgba(255,255,255,.4),
0 6px 12px rgba(0,0,0,.25);

z-index:5;

}

.chip::before{

content:"";

position:absolute;

left:22px;
top:0;

width:2px;
height:100%;

background:#8c6700;

}

.chip::after{

content:"";

position:absolute;

top:26px;
left:0;

width:100%;
height:2px;

background:#8c6700;

}

.nfc{

position:absolute;

right:32px;

top:100px;

font-size:28px;

opacity:.85;

transform:rotate(90deg);

z-index:5;

}

.cardNumber{

margin-top:42px;

font-size:28px;

font-weight:600;

letter-spacing:3px;

position:relative;

z-index:5;

}

.cardFooter{

display:flex;

justify-content:space-between;

margin-top:38px;

position:relative;

z-index:5;

}

.smallTitle{

font-size:11px;

text-transform:uppercase;

letter-spacing:1px;

opacity:.7;

}

.cardValue{

margin-top:6px;

font-size:16px;

font-weight:600;

}

.creditCardShine{

position:absolute;

top:-180px;
left:-200px;

width:130px;
height:500px;

background:
rgba(255,255,255,.18);

transform:rotate(30deg);

animation:shine 6s linear infinite;

}

@keyframes shine{

0%{

left:-220px;

}

100%{

left:620px;

}

}

.amountBox{

margin-top:28px;

background:#fff;

border-radius:18px;

padding:22px;

box-shadow:
0 12px 30px rgba(0,0,0,.08);

}

.amountTitle{

font-size:14px;

color:#777;

}

.amount{

font-size:34px;

font-weight:700;

color:#184437;

margin-top:8px;

}

@media(max-width:992px){

.wrapper{

grid-template-columns:1fr;

}

.leftPanel{

order:2;

}

.rightPanel{

order:1;

}

.creditCard{

max-width:430px;

margin:auto;

}

}
.btn{

transition:.3s;

}

.btn:hover{

transform:translateY(-3px);

box-shadow:0 15px 30px rgba(0,0,0,.15);


}
.acceptedCards{

display:flex;

align-items:center;

gap:20px;

margin-bottom:35px;

}

.acceptedCards img{

height:40px;

background:#fff;

padding:8px;

border-radius:10px;

box-shadow:0 5px 15px rgba(0,0,0,.08);

transition:.3s;

}

.acceptedCards img:hover{

transform:translateY(-5px);

box-shadow:0 10px 25px rgba(0,0,0,.18);

}

.accepted-cards{

    display:flex;

    gap:18px;

    align-items:center;

    margin-top:12px;

}

.accepted-cards img{

    height:28px;

    width:auto;

    object-fit:contain;

}

</style>

</head>

<body>

<div class="wrapper">

<div class="leftPanel">

<div class="creditCard">

<div class="creditCardShine"></div>

<div class="bank">

Apartment Hub

</div>

<div class="logo">

<img id="brandLogo"
     src="../images/Visa_Inc._logo_(1992–1999).svg" 
     style="height:40px;">

</div>

<div class="chip"></div>

<div class="nfc">


</div>

<div
class="cardNumber"
id="previewNumber">

•••• •••• •••• ••••

</div>

<div class="cardFooter">

<div>

<div class="smallTitle">

Card Holder

</div>

<div
class="cardValue"
id="previewName">

YOUR NAME

</div>

</div>

<div>

<div class="smallTitle">

Expires

</div>

<div
class="cardValue"
id="previewExpiry">

MM/YY

</div>

</div>

</div>

</div>

<div class="amountBox">

<div class="amountTitle">

Amount to Pay

</div>

<div class="amount">

Rs. <?=number_format($amount,2)?>

</div>

</div>

</div>

<div class="rightPanel">

<div class="mb-4">

<h2
style="
font-weight:700;
color:#184437;
font-size:34px;
">

<?=htmlspecialchars($title)?>

</h2>

<p
style="
color:#777;
margin-top:8px;
">

Complete your payment securely using your debit or credit card.

</p>

</div>


<div
style="
background:#f5fbf8;
border-left:5px solid #1f6b57;
padding:18px;
border-radius:18px;
margin-bottom:30px;
">

<div
style="
font-weight:700;
color:#184437;
font-size:17px;
">

🔒 Secure Payment

</div>

<div
style="
font-size:14px;
color:#666;
margin-top:6px;
">

Your payment is protected using
<strong>256-bit SSL encryption.</strong>

</div>

</div>


<form
id="cardForm"
method="POST"
action="process_card_payment.php">

<input
type="hidden"
name="type"
value="<?=htmlspecialchars($type)?>">

<input
type="hidden"
name="id"
value="<?=$id?>">


<div class="mb-4">

<label class="form-label fw-semibold">

Card Number

</label>

<div class="input-group">

<span class="input-group-text bg-white">

<i class="bi bi-credit-card-2-front"></i>

</span>

<input
type="text"
class="form-control"
id="cardNumber"
name="card_number"
maxlength="19"
placeholder="1234 5678 9012 3456"
required>

</div>

</div>


<div class="mb-4">

<label class="form-label fw-semibold">

Card Holder Name

</label>

<div class="input-group">

<span class="input-group-text bg-white">

<i class="bi bi-person"></i>

</span>

<input
type="text"
class="form-control"
id="cardName"
name="card_name"
placeholder="John Doe"
required>

</div>

</div>


<div class="row">

<div class="col-md-6">

<div class="mb-4">

<label class="form-label fw-semibold">

Expiry

</label>

<div class="input-group">

<span class="input-group-text bg-white">

<i class="bi bi-calendar-event"></i>

</span>

<input
type="text"
class="form-control"
id="expiry"
name="expiry"
maxlength="5"
placeholder="MM/YY"
required>

</div>

</div>

</div>


<div class="col-md-6">

<div class="mb-4">

<label class="form-label fw-semibold">

CVV

</label>

<div class="input-group">

<span class="input-group-text bg-white">

<i class="bi bi-shield-lock"></i>

</span>

<input
type="password"
class="form-control"
id="cvv"
name="cvv"
maxlength="4"
placeholder="123"
required>

</div>

</div>

</div>

</div>


<div
class="d-flex
justify-content-between
align-items-center
mb-4">

<div>

<input
class="form-check-input"
type="checkbox"
checked>

<label
class="form-check-label ms-2">

Save this card securely

</label>

</div>

<div
class="text-success
fw-bold">

<i class="bi bi-patch-check-fill"></i>

Verified

</div>

</div>


<div
style="
font-weight:600;
margin-bottom:15px;
">

Accepted Cards

</div>

<div
style="
display:flex;
gap:12px;
flex-wrap:wrap;
margin-bottom:35px;
">

<div class="acceptedCards">

<img src="../images/Visa_Inc._logo_(1992–1999).svg" alt="Visa">
<img src="../images/Mastercard-logo.svg" alt="MasterCard">
</div>




</div>


<button
type="submit"
class="btn w-100 text-white"
style="
height:60px;
font-size:18px;
font-weight:700;
border-radius:18px;
background:
linear-gradient(
135deg,
#184437,
#2c8168
);
">

<i class="bi bi-lock-fill"></i>

Pay Rs.
<?=number_format($amount,2)?>

Securely

</button>


<a

href="javascript:history.back()"
class="btn btn-outline-danger w-100 mt-3"
style="
height:55px;
border-radius:18px;
font-weight:600;
padding-top:13px;
">

Cancel Payment

</a>

</form>
<script>

const cardNumber =
document.getElementById("cardNumber");

const cardName =
document.getElementById("cardName");

const expiry =
document.getElementById("expiry");

const cvv =
document.getElementById("cvv");

const previewNumber =
document.getElementById("previewNumber");

const previewName =
document.getElementById("previewName");

const previewExpiry =
document.getElementById("previewExpiry");



cardNumber.addEventListener("input", function(){

    let value = this.value.replace(/\D/g,'');

    if(value.length > 16){
        value = value.substring(0,16);
    }

    value = value.replace(/(.{4})/g,"$1 ").trim();

    this.value = value;

    previewNumber.innerHTML = value || "•••• •••• •••• ••••";

    let digits = value.replace(/\s/g,'');

    const brandLogo = document.getElementById("brandLogo");

    if(digits.startsWith("4")){

        brandLogo.src="../images/Visa_Inc._logo_(1992–1999).svg";

    }
    else if(digits.startsWith("5") || digits.startsWith("2")){

        brandLogo.src="../images/Mastercard-logo.svg";

   
        

    }

});



cardName.addEventListener("input",function(){

previewName.innerHTML=

this.value.toUpperCase()

||

"YOUR NAME";

});



expiry.addEventListener("input",function(){

let value=this.value.replace(/\D/g,'');

if(value.length>=3){

value=value.substring(0,2)

+"/"

+

value.substring(2,4);

}

this.value=value;

previewExpiry.innerHTML=

value ||

"MM/YY";

});



cvv.addEventListener("input",function(){

this.value=this.value.replace(/\D/g,'');

});



document
.getElementById("cardForm")
.addEventListener("submit",function(e){

let number=

cardNumber.value.replace(/\s/g,'');

if(number.length!=16){

e.preventDefault();

alert("Please enter a valid card number.");

return;

}

if(cardName.value.length<3){

e.preventDefault();

alert("Enter card holder name.");

return;

}

if(expiry.value.length!=5){

e.preventDefault();

alert("Enter expiry date.");

return;

}

if(cvv.value.length<3){

e.preventDefault();

alert("Invalid CVV.");

return;

}

});

</script>

<div
id="paymentOverlay"
style="

display:none;

position:fixed;

top:0;
left:0;

width:100%;
height:100%;

background:rgba(0,0,0,.65);

z-index:9999;

justify-content:center;

align-items:center;

">

<div

style="

background:white;

padding:45px;

width:420px;

max-width:95%;

border-radius:25px;

text-align:center;

box-shadow:0 30px 60px rgba(0,0,0,.25);

">

<div

class="spinner-border text-success"

style="

width:70px;

height:70px;

">

</div>

<h3

class="mt-4">

Processing Payment

</h3>

<p

class="text-muted">

Please wait...

Do not close this window.

</p>

<div

class="progress mt-4"

style="height:12px;">

<div

id="progressBar"

class="progress-bar progress-bar-striped progress-bar-animated bg-success"

style="width:0%;">

</div>

</div>

</div>

</div>

<script>

const form = document.getElementById("cardForm");
const overlay = document.getElementById("paymentOverlay");
const progress = document.getElementById("progressBar");

form.addEventListener("submit", function(e){

    if(cardNumber.value.replace(/\s/g,'').length != 16) return;
    if(cardName.value.trim().length < 3) return;
    if(expiry.value.length != 5) return;
    if(cvv.value.length < 3) return;

    overlay.style.display = "flex";

    let width = 0;

    let timer = setInterval(function(){

        width += 2;

        progress.style.width = width + "%";

        if(width >= 100){

            clearInterval(timer);

        }

    },40);

});

window.addEventListener("load",function(){

    document.querySelector(".creditCard").style.transform="translateY(20px)";
    document.querySelector(".creditCard").style.opacity="0";

    setTimeout(function(){

        document.querySelector(".creditCard").style.transition="all .7s ease";
        document.querySelector(".creditCard").style.transform="translateY(0)";
        document.querySelector(".creditCard").style.opacity="1";

    },200);

    document.querySelector(".rightPanel").style.transform="translateX(40px)";
    document.querySelector(".rightPanel").style.opacity="0";

    setTimeout(function(){

        document.querySelector(".rightPanel").style.transition="all .7s ease";
        document.querySelector(".rightPanel").style.transform="translateX(0)";
        document.querySelector(".rightPanel").style.opacity="1";

    },350);

});

document.querySelectorAll("input").forEach(function(input){

    input.addEventListener("focus",function(){

        this.style.borderColor="#1f6b57";
        this.style.boxShadow="0 0 0 .2rem rgba(31,107,87,.18)";

    });

    input.addEventListener("blur",function(){

        this.style.boxShadow="none";

    });

});

</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</div>

</div>

</body>
</html>