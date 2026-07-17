<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
 <meta name="viewport" content="width=device-width, initial-scale=1.0">
 <link rel="icon" type="image/png" href="images/log.png"/>
 <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
<title>Hospital Navigation</title>
 <link rel="stylesheet" href="bootstrap/swiper-bundle.min.css">
    <link rel="stylesheet" href="Font-Awesome-5.15.4/css/all.min.css">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
<style>
    
html, body {
    height: 100%;
    margin: 0;
    /* overflow: hidden; */
    background: #000;
}
#map {
    width: 100%;
    height: 100%;
     margin-top: 56px;
}
.block-label {
    background: rgba(0,0,0,0.75);
    color: #fff;
    border-radius: 4px;
    padding: 3px 8px;
    font-size: 12px;
    font-weight: bold;
}
.nav-btn {
    position:absolute;
    top:20px;
    right:20px;
    z-index:1000;
    background:#00ffd5;
    border:none;
    padding:12px 18px;
    border-radius:10px;
    font-weight:bold;
    cursor:pointer;
}
#sidePanel {
    position: fixed;
    top: 0;
    left: -280px;
    width: 280px;
    height: 100%;
    background: rgba(0,0,0,0.9);
    color: white;
    z-index: 4000;
    padding: 20px;
    transition: 0.3s;
    font-family: Arial;
}
#sidePanel h3 { color:#00ffd5 }
#sidePanel button,#sidePanel select {
    width:100%;
    padding:10px;
    margin-top:10px;
    background:#00ffd5;
    border:none;
    border-radius:6px;
    font-weight:bold;
}
#panelToggle{
    position:fixed;
    top:20px;
    left:20px;
    z-index:4500;
    background:#00ffd5;
    padding:10px 14px;
    border-radius:8px;
}

/* TURN BY TURN UI */
#navBox{
    position:fixed;
    bottom:30px;
    left:50%;
    transform:translateX(-50%);
    background:black;
    color:#00ff00;
    padding:22px 30px;
    border-radius:16px;
    font-family:Arial;
    font-size:26px;
    font-weight:bold;
    z-index:3000;
    min-width:320px;
    text-align:center;
    display:none;
    box-shadow:0 0 20px #00ff00;
}
/* Common Navbar Styles */
        .navbar {
            background: linear-gradient(90deg, #1c1c1c, #333);
            padding: 15px 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
        }

        .navbar-brand {
            display: flex;
            align-items: center;
            font-size: 1.8rem;
            font-family: 'Poppins', sans-serif;
            font-weight: 500;
            color: #fff;
            text-transform: uppercase;
        }
 .navbar-brand img {
            width: 45px;
            margin-right: 12px;
        } .navbar-nav {
            display: flex;
            align-items: center;
            list-style-type: none;
            margin: 0;
            padding: 0;
        }

        .navbar-nav .nav-item {
            margin-left: 20px;
        }

        .navbar-nav .nav-link {
            color: #f8f9fa;
            font-size: 1.05rem;
            font-family: 'Poppins', sans-serif;
            font-weight: 400;
            padding: 8px 18px;
            text-decoration: none;
            transition: color 0.3s ease, background-color 0.3s ease, transform 0.3s;
        }

        .navbar-nav .nav-link:hover {
            color: #ffcc00;
            background-color: rgba(255, 255, 255, 0.08);
            border-radius: 5px;
            transform: scale(1.05);
            text-shadow: 0px 0px 8px rgba(255, 204, 0, 0.7);
        }

        .navbar-toggler {
            display: none;
        }

        .navbar-collapse {
            display: flex !important;
        }

        @media (max-width: 991px) {
            .navbar-nav {
                flex-direction: row;
                justify-content: space-between;
                width: 100%;
            }
        }

        /* Additional Styling for Home Page */
        /* Swiper Carousel Styling */
        .swiper-container {
            width: 100%;
            height: 500px;
            margin: 30px 0;
        }

        .swiper-slide {
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #f0f0f0;
        }

        .swiper-slide img {
            width: 55%;
            height: 100%;
            object-fit: cover;
            border-radius: 15px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
        }

        .slide-caption {
            width: 45%;
            padding: 20px;
            background-color: rgba(0, 128, 128, 0.85);
            color: #fff;
            margin-left: 20px;
            border-radius: 10px;
            font-family: 'Poppins', sans-serif;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .slide-caption h5 {
            font-size: 2em;
            font-weight: bold;
            color: #ffd700;
            margin-bottom: 15px;
        }

        .slide-caption p {
            font-size: 1.2em;
            line-height: 1.6;
        }

        /* Swiper Navigation Buttons */
        .swiper-button-next,
        .swiper-button-prev {
            color: #003366;
        }

        /* Footer Styling */
        footer {
            background-color: #1c1c1c;
            color: #f8f9fa;
            padding: 30px 20px;
            text-align: center;
            font-size: 1rem;
            font-family: 'Poppins', sans-serif;
        }

        footer a {
            color: #ffcc00;
            margin: 0 10px;
            font-weight: 500;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        footer a:hover {
            color: #fff;
        }
/* === MAP PAGE NAVBAR FIX === */
/* === MAP PAGE NAVBAR FIX === */
nav.map-navbar {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    height: 56px;
    padding: 4px 20px;
    z-index: 3000;
}

nav.map-navbar .navbar-brand {
    font-size: 1.35rem;
    line-height: 1;
}

nav.map-navbar .navbar-brand img {
    width: 34px;
}

nav.map-navbar .nav-link {
    font-size: 0.95rem;
    padding: 4px 10px;
}

/* === FORCE COMPACT NAVBAR (MAP PAGE ONLY) === */
nav.map-navbar {
    height: 56px !important;
    padding: 4px 20px !important;
}

nav.map-navbar .navbar-brand {
    font-size: 1.35rem !important;
    line-height: 1 !important;
}

nav.map-navbar .navbar-brand img {
    width: 34px !important;
    height: auto;
}

nav.map-navbar .nav-link {
    font-size: 0.95rem !important;
    padding: 4px 10px !important;
}
/* Hide outside-hospital popup message only */
.outside-warning,
.location-warning,
#outsideHospitalMessage {
    display: none !important;
}
</style>
</head>

<body>
<nav class="navbar navbar-expand-lg navbar-dark map-navbar">
     <div class="navbar-brand">
        <img src="images/log.png" alt="Hospital Logo"> DTCSH
    </div>
    <div class="navbar-collapse" id="navbarNav">
        <ul class="navbar-nav ml-auto">
            <li class="nav-item active">
                <a class="nav-link" href="index.php"><i class="fas fa-home"></i> Home</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="about.php"><i class="fas fa-info-circle"></i> About</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="contact.php"><i class="fas fa-envelope"></i> Contact Us</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="news.php"><i class="fas fa-newspaper"></i> News</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="developer.php"><i class="fas fa-code"></i> Navigation</a>
            </li>
        </ul>
    </div>
</nav>

<div id="panelToggle" onclick="togglePanel()">☰</div>

<div id="sidePanel">
    <h3>Hospital Navigation</h3>
    <div id="outsideAlert" class="alert alert-danger mt-2" style="display:none;">
    <!-- 🚫 You are outside the hospital area --> 
</div> 

    <div id="locStatus">Location: Not detected</div>
    <button onclick="detectLocation()">Detect My Location</button>
    <select id="destinationSelect">
        <option value="">Select Destination</option>
    </select>
    <button onclick="startSelectedRoute()">Start Route</button>
</div>
<div id="map"></div>
<div id="navBox">Waiting…</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    let locationWatcher = null;
    // const TEST_MODE = true; // 🔴 set to false in production
//     const TEST_MODE = true;
// const MAX_ALLOWED_ACCURACY = 35; // meters
// const BOUNDARY_BUFFER = 5; // meters
let outsideAlertShown = true;
// const TEST_LOCATION = [11.853194, 38.013694]; // hospital entrance

const map = L.map('map',{minZoom:18,maxZoom:22});
L.tileLayer('https://mt1.google.com/vt/lyrs=s&x={x}&y={y}&z={z}',{maxZoom:22}).addTo(map);

/* ================= HOSPITAL BOUNDARY ================= */
const hospitalBoundary = [
 [11.852583,38.014833],[11.853194,38.013667],[11.853500,38.012999],[11.853999,38.012111],
 [11.855278,38.012667],[11.856028,38.013056],[11.855806,38.014000],[11.855583,38.014806],
 [11.855333,38.015694],[11.854889,38.015639],[11.853944,38.015389],[11.852583,38.014833]
];

L.polygon(hospitalBoundary,{color:"#FFD700",weight:3,fillOpacity:0}).addTo(map);
const world = [[90,-180],[90,180],[-90,180],[-90,-180]];
L.polygon([world, hospitalBoundary],{fillColor:"#000",fillOpacity:1,stroke:false}).addTo(map);
const bounds = L.latLngBounds(hospitalBoundary);
map.fitBounds(bounds);
map.setMaxBounds(bounds);

/* ================= BLOCKS ================= */
const blocks=[
 {name:"Student Classroom",coords:[11.853833,38.012778]},
 {name:"Reception",coords:[11.854056,38.014222]},
 {name:"Men Dormitory",coords:[11.855139,38.014417]},
 {name:"Female Dormitory",coords:[11.855028,38.015028]},
 {name:"Pharmacy",coords:[11.854333,38.013694]},
 {name:"Admin Block",coords:[11.853999,38.015111]},
 {name:"Laboratory",coords:[11.853667,38.014639]},
 {name:"Accountant Block",coords:[11.853722,38.013444]},
 {name:"Triage",coords:[11.854111,38.014139]}
];

blocks.forEach(b=>{
 L.marker(b.coords).addTo(map).bindTooltip(b.name,{permanent:true,className:"block-label"});
 document.getElementById("destinationSelect").add(new Option(b.name,b.name));
});

/* ================= ROADS ================= */
const entrance=[11.853194,38.013694], accountant=[11.853722,38.013444], classroom=[11.853833,38.012778];
const reception=[11.854056,38.014222], laboratory=[11.853667,38.014639], admin=[11.853999,38.015111];
const pharmacy=[11.854333,38.013694], menDorm=[11.855139,38.014417];

const road1=[entrance,[11.853500,38.013833],[11.853722,38.013861],[11.853861,38.013556],accountant];
const road2=[accountant,[11.853889,38.013500],[11.853972,38.013222],[11.854000,38.013111],classroom];
const road3=[entrance,[11.853500,38.013833],[11.853667,38.013889],[11.853667,38.014083],reception];
const road4=[entrance,[11.853500,38.013833],[11.853667,38.013889],[11.853667,38.014083],[11.853667,38.014306],laboratory];
const road5=[entrance,[11.853500,38.013833],[11.853667,38.013889],[11.853667,38.014083],[11.853667,38.014306],[11.853583,38.014667],[11.853750,38.014778],[11.853889,38.014917],admin];
const road6=[entrance,[11.853472,38.013833],[11.853694,38.013861],[11.853999,38.013889],[11.854222,38.013972],pharmacy];
const road7=[entrance,[11.853472,38.013833],[11.853694,38.013861],[11.854000,38.013889],[11.854222,38.013972],[11.854917,38.014194],menDorm];

const allRoads=[road1,road2,road3,road4,road5,road6,road7];
allRoads.forEach(r=>L.polyline(r,{color:"#00ffd5",weight:6,dashArray:"8,6"}).addTo(map));

/* ================= USER ================= */
const navDot=L.circleMarker([0,0],{radius:8,color:"#00ffd5",fillColor:"#00ffd5",fillOpacity:1}).addTo(map);
let realUserLocation=null;

/* ================= MISSING GEOMETRY FUNCTIONS ================= */
function dist(a,b){return Math.hypot(a[0]-b[0],a[1]-b[1]);}

function isInside(p,poly){
 let x=p[0],y=p[1],inside=false;
 for(let i=0,j=poly.length-1;i<poly.length;j=i++){
  let xi=poly[i][0],yi=poly[i][1],xj=poly[j][0],yj=poly[j][1];
  let intersect=((yi>y)!=(yj>y))&&(x<(xj-xi)*(y-yi)/(yj-yi)+xi);
  if(intersect) inside=!inside;
 }
 return inside;
}
function updateOutsideAlert(isInsideHospital) {
    const alertBox = document.getElementById("outsideAlert");

    if (isInsideHospital) {
        alertBox.style.display = "none";
    } else {
        alertBox.style.display = "block";
    }
}

function snapToRoad(p){
 let best=null,min=Infinity;
 allRoads.forEach(r=>{
  for(let i=0;i<r.length-1;i++){
   let a=r[i],b=r[i+1];
   let t=((p[0]-a[0])*(b[0]-a[0])+(p[1]-a[1])*(b[1]-a[1]))/((b[0]-a[0])**2+(b[1]-a[1])**2);
   t=Math.max(0,Math.min(1,t));
   let q=[a[0]+t*(b[0]-a[0]),a[1]+t*(b[1]-a[1])];
   let d=dist(p,q);
   if(d<min){min=d;best=q;}
  }
 });
 return best;
}

/* ================= MISSING PATHFINDING SYSTEM ================= */
const graph={};
function addEdge(a,b){
 const A=a.join(","),B=b.join(",");
 if(!graph[A])graph[A]=[];
 if(!graph[B])graph[B]=[];
 const w=dist(a,b);
 graph[A].push({node:B,weight:w});
 graph[B].push({node:A,weight:w});
}
allRoads.forEach(r=>{for(let i=0;i<r.length-1;i++)addEdge(r[i],r[i+1]);});

function findShortestPath(start,end){
 const s=start.join(","),e=end.join(",");
 const Q=new Set(Object.keys(graph)),d={},p={};
 Q.forEach(n=>d[n]=Infinity); d[s]=0;
 while(Q.size){
  let u=[...Q].reduce((a,b)=>d[a]<d[b]?a:b);
  Q.delete(u);
  graph[u].forEach(n=>{
   let alt=d[u]+n.weight;
   if(alt<d[n.node]){d[n.node]=alt;p[n.node]=u;}
  });
 }
 const path=[]; let u=e;
 while(u){path.unshift(u.split(",").map(Number));u=p[u];}
 return path;
}

function getClosestGraphNode(p){
 let best=null,min=Infinity;
 Object.keys(graph).forEach(k=>{
  const n=k.split(",").map(Number);
  const d=dist(p,n);
  if(d<min){min=d;best=n;}
 });
 return best;
}

function buildRoute(a,b){
 return findShortestPath(getClosestGraphNode(a),getClosestGraphNode(b));
}

/* ================= MISSING ROUTE DRAWING ================= */
let routeLine=null;
function drawRoute(path){
 if(routeLine) map.removeLayer(routeLine);
 routeLine=L.polyline(path,{color:"#00ff00",weight:8}).addTo(map);
 return routeLine;
}

/* ================= TURN ENGINE ================= */
let activeRoute=null;
let currentSegment=0;

function meters(a,b){
 const R=6371000;
 const dLat=(b[0]-a[0])*Math.PI/180;
 const dLon=(b[1]-a[1])*Math.PI/180;
 const la1=a[0]*Math.PI/180;
 const la2=b[0]*Math.PI/180;
 const x=dLat;
 const y=dLon*Math.cos((la1+la2)/2);
 return Math.sqrt(x*x+y*y)*R;
}

function bearing(a,b){
 return Math.atan2(b[1]-a[1],b[0]-a[0])*180/Math.PI;
}

function updateTurn(){
 if(!activeRoute || !realUserLocation) return;

 if(currentSegment >= activeRoute.length-1){
  document.getElementById("navBox").innerText="🎯 You have arrived";
  return;
 }

 const A=realUserLocation;
 const B=activeRoute[currentSegment+1];
 const d=meters(A,B);

 if(d<2){
  currentSegment++;
  updateTurn();
  return;
 }

 let msg="Continue straight";

 if(currentSegment < activeRoute.length-2){
  const C=activeRoute[currentSegment+2];
  const ang=bearing(B,C)-bearing(A,B);
  if(ang>30) msg="Turn Right";
  if(ang<-30) msg="Turn Left";
 }

 document.getElementById("navBox").innerText=msg+" in "+Math.round(d)+" m";
}

/* Hook into your existing drawRoute */
const oldDraw=drawRoute;
drawRoute=function(path){
 oldDraw(path);
 activeRoute=path;
 currentSegment=0;
 document.getElementById("navBox").style.display="block";
 updateTurn();
};

/* ================= GPS DETECTION ================= */
function detectLocation() {

  // Prevent multiple watchers
  if (locationWatcher !== null) return;

  document.getElementById("locStatus").innerText = "📡 Tracking location...";

  // 🧪 TEST MODE (static, no walking)
//   if (TEST_MODE) {
//     const raw = TEST_LOCATION;

//     realUserLocation = snapToRoad(raw);
//     navDot.setLatLng(realUserLocation);
//     map.setView(realUserLocation, 20);

//     document.getElementById("locStatus").innerText =
//       "🧪 Test mode: simulated location";

//     return;
//   }

  // 🧭 REAL MODE (walking works)
 locationWatcher = navigator.geolocation.watchPosition(
  pos => {
    const raw = [pos.coords.latitude, pos.coords.longitude];

    // if (pos.coords.accuracy > MAX_ALLOWED_ACCURACY) return;

    const insideHospital = isInside(raw, hospitalBoundary);

    // Update side panel alert
    updateOutsideAlert(insideHospital);

    if (!insideHospital) {
      document.getElementById("locStatus").innerText = "🚫 Outside hospital";
      return;
    }

    realUserLocation = snapToRoad(raw);
    navDot.setLatLng(realUserLocation);
    map.setView(realUserLocation, 20);

    document.getElementById("locStatus").innerText = "✅ Inside hospital";
  },
  err => {
    document.getElementById("locStatus").innerText = "❌ GPS Error";
  },
  {
    enableHighAccuracy: true,
    maximumAge: 1000,
    timeout: 10000
  }
  
);
}
/* ================= START NAVIGATION ================= */
function startSelectedRoute(){
 if(!realUserLocation){
   document.getElementById("locStatus").innerText="⚠️ Detect your location";
   return alert("Detect location first");
 }
 
 const dest=document.getElementById("destinationSelect").value;
 if(dest===""){
   document.getElementById("locStatus").innerText="⚠️ Select a destination";
   return alert("Select destination");
 }
 
 const block=blocks.find(b=>b.name===dest);
 if(!block){
   alert("Destination not found");
   return;
 }
 
 const path=buildRoute(realUserLocation,block.coords);
 if(!path || path.length<2){
   alert("No path found");
   return;
 }
 
 drawRoute(path);
}

function togglePanel(){
 const p=document.getElementById("sidePanel");
 p.style.left=(p.style.left==="0px"?"-280px":"0px");
}
</script>
</body>
</html>