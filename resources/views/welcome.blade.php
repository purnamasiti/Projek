<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Manajemen Rating Buku</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f7f9fb;
        }

        .tab-button {
            transition: all 0.2s ease;
            position: relative;
            padding: 10px 15px;
            font-weight: 600;
        }

        .tab-button.active {
            color: #1e40af;
            /* blue-800 */
        }

        .tab-button.active::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 100%;
            height: 3px;
            background-color: #1e40af;
            /* blue-800 */
            border-radius: 2px;
        }

        /* Custom scrollbar for table container */
        .overflow-x-auto::-webkit-scrollbar {
            height: 8px;
        }

        .overflow-x-auto::-webkit-scrollbar-thumb {
            background-color: #cbd5e1;
            border-radius: 4px;
        }

        .overflow-x-auto::-webkit-scrollbar-track {
            background-color: #f1f5f9;
        }
    </style>
</head>

<body class="min-h-screen">

    <div class="container mx-auto p-4 md:p-8">
        <!-- Header & Navigation -->
        <header class="bg-white shadow-lg rounded-xl mb-6 p-4 md:p-6">
            <h1 class="text-3xl font-bold text-gray-800 mb-2">Perpustakaan Digital</h1>
            <p class="text-gray-500 mb-4">Kelola dan Beri Rating pada Koleksi Buku Favorit Anda.</p>

            <!-- Navigation Tabs -->
            <div class="flex border-b border-gray-200">
                <button id="nav-books" onclick="changePage('books')"
                    class="tab-button active text-gray-700 hover:text-blue-700">Daftar Buku</button>
                <button id="nav-authors" onclick="changePage('authors')"
                    class="tab-button text-gray-700 hover:text-blue-700 ml-4">Penulis Terkenal</button>
                <button id="nav-input" onclick="changePage('input')"
                    class="tab-button text-gray-700 hover:text-blue-700 ml-4">Input Rating</button>
            </div>

            <!-- User ID Display for Collaboration -->
            <div id="user-info" class="mt-3 text-xs text-gray-400">
                <span id="auth-status">Menunggu autentikasi...</span>
            </div>
        </header>

        <!-- Main Content Area -->
        <main id="content-area" class="bg-white shadow-lg rounded-xl p-4 md:p-6 min-h-[60vh]">
            <!-- Content will be rendered here by JavaScript -->
        </main>

        <!-- Modal for Success/Error Messages -->
        <div id="modal-message" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden items-center justify-center z-50">
            <div class="bg-white p-6 rounded-lg shadow-2xl max-w-sm w-full transform transition-all">
                <h3 id="modal-title" class="text-xl font-bold mb-3 text-gray-800">Pesan</h3>
                <p id="modal-body" class="text-gray-600 mb-4"></p>
                <button onclick="closeModal()"
                    class="w-full bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700 transition">Tutup</button>
            </div>
        </div>

    </div>

    <!-- Firebase SDK Imports -->
    <script type="module">
        import { initializeApp } from "https://www.gstatic.com/firebasejs/11.6.1/firebase-app.js";
        import { getAuth, signInAnonymously, signInWithCustomToken, onAuthStateChanged } from "https://www.gstatic.com/firebasejs/11.6.1/firebase-auth.js";
        import { getFirestore, doc, onSnapshot, collection, query, setDoc, updateDoc, arrayUnion, runTransaction, getDocs } from "https://www.gstatic.com/firebasejs/11.6.1/firebase-firestore.js";
        import { setLogLevel } from "https://www.gstatic.com/firebasejs/11.6.1/firebase-firestore.js";

        // Global Firebase Variables (Mandatory usage of Canvas environment vars)
        const appId = typeof __app_id !== 'undefined' ? __app_id : 'default-app-id';

        // ** PERBAIKAN: Berikan fallback configuration jika variabel lingkungan hilang **
        const defaultFirebaseConfig = { projectId: 'default-project-id' };
        const firebaseConfig = typeof __firebase_config !== 'undefined' ? JSON.parse(__firebase_config) : defaultFirebaseConfig;
        const initialAuthToken = typeof __initial_auth_token !== 'undefined' ? __initial_auth_token : null;

        // Internal state
        window.firebaseReady = false;
        window.isAuthReady = false; // NEW STATE: Tracks if Auth has completed its first check
        window.db = null;
        window.auth = null;
        window.userId = null;
        window.data = { books: [], authors: [] };

        setLogLevel('Debug');

        // Utility to generate Firestore paths for Public data
        const getPublicCollectionPath = (collectionName) => `/artifacts/${appId}/public/data/${collectionName}`;

        // Utility to show modal messages
        window.showModal = (title, body) => {
            document.getElementById('modal-title').textContent = title;
            document.getElementById('modal-body').textContent = body;
            document.getElementById('modal-message').classList.remove('hidden');
            document.getElementById('modal-message').classList.add('flex');
        };

        window.closeModal = () => {
            document.getElementById('modal-message').classList.add('hidden');
            document.getElementById('modal-message').classList.remove('flex');
        };

        // --- Mock Data / Initial Data Setup (Used for reference only) ---
        const MOCK_AUTHORS = [
            // --- Penulis Asli (4) ---
            { id: 'a1', name: 'Andrea Hirata' },
            { id: 'a2', name: 'Tere Liye' },
            { id: 'a3', name: 'Pramoedya Ananta Toer' },
            { id: 'a4', name: 'J.K. Rowling' },

            // --- Penulis Tambahan (96 Penulis Palsu) ---
            { id: 'a5', name: 'Eka Kurniawan' },
            { id: 'a6', name: 'Dewi Lestari' },
            { id: 'a7', name: 'Seno Gumira Ajidarma' },
            { id: 'a8', name: 'Ahmad Tohari' },
            { id: 'a9', name: 'Leila S. Chudori' },
            { id: 'a10', name: 'Anindita Kirana' },
            { id: 'a11', name: 'Risa Saraswati' },
            { id: 'a12', name: 'Okky Madasari' },
            { id: 'a13', name: 'Felix Siauw' },
            { id: 'a14', name: 'Fiersa Besari' },
            { id: 'a15', name: 'Raditya Dika' },
            { id: 'a16', name: 'Asma Nadia' },
            { id: 'a17', name: 'Habiburrahman El Shirazy' },
            { id: 'a18', name: 'Pidi Baiq' },
            { id: 'a19', name: 'W.S. Rendra' },
            { id: 'a20', name: 'Chairil Anwar' },
            { id: 'a21', name: 'Taufiq Ismail' },
            { id: 'a22', name: 'Ajip Rosidi' },
            { id: 'a23', name: 'Budi Darma' },
            { id: 'a24', name: 'Nh. Dini' },
            { id: 'a25', name: 'Sartono Kartodirdjo' },
            { id: 'a26', name: 'Kuntowijoyo' },
            { id: 'a27', name: 'Sapardi Djoko Damono' },
            { id: 'a28', name: 'Ayu Utami' },
            { id: 'a29', name: 'Goenawan Mohamad' },
            { id: 'a30', name: 'Dee Lestari' },
            { id: 'a31', name: 'Bernard Batubara' },
            { id: 'a32', name: 'Miranda S.' },
            { id: 'a33', name: 'Bayu Wira' },
            { id: 'a34', name: 'Citra Hapsari' },
            { id: 'a35', name: 'Donny Dhirgantoro' },
            { id: 'a36', name: 'Gita Savitri' },
            { id: 'a37', name: 'Hendri Kurniawan' },
            { id: 'a38', name: 'Intan Permata' },
            { id: 'a39', name: 'Joko Pinurbo' },
            { id: 'a40', name: 'Karina Suwandi' },
            { id: 'a41', name: 'Lukman Sardi' },
            { id: 'a42', name: 'Maya Puspita' },
            { id: 'a43', name: 'Nino Fernandez' },
            { id: 'a44', name: 'Olivia Jensen' },
            { id: 'a45', name: 'Pandji Pragiwaksono' },
            { id: 'a46', name: 'Quinsha Rahman' },
            { id: 'a47', name: 'Raffi Ahmad' },
            { id: 'a48', name: 'Sinta Nuriyah' },
            { id: 'a49', name: 'Tegar Satria' },
            { id: 'a50', name: 'Umar Kayam' },
            { id: 'a51', name: 'Vina Panduwinata' },
            { id: 'a52', name: 'Wisnu Adi' },
            { id: 'a53', name: 'Xavier Pranoto' },
            { id: 'a54', name: 'Yuni Shara' },
            { id: 'a55', name: 'Zulfa Hanum' },
            { id: 'a56', name: 'Alpha Nugraha' },
            { id: 'a57', name: 'Bagus Setyawan' },
            { id: 'a58', name: 'Cahya Ramadhani' },
            { id: 'a59', name: 'Dharma Putra' },
            { id: 'a60', name: 'Eliza Kusuma' },
            { id: 'a61', name: 'Fahmi Ridwan' },
            { id: 'a62', name: 'Gilang Dirga' },
            { id: 'a63', name: 'Hesti Purwadinata' },
            { id: 'a64', name: 'Indra Bekti' },
            { id: 'a65', name: 'Juwita Bahar' },
            { id: 'a66', name: 'Kiki Amalia' },
            { id: 'a67', name: 'Lia Fitriani' },
            { id: 'a68', name: 'Maudy Ayunda' },
            { id: 'a69', name: 'Naufal Azka' },
            { id: 'a70', name: 'Oki Setiana Dewi' },
            { id: 'a71', name: 'Prilly Latuconsina' },
            { id: 'a72', name: 'Rizky Nazar' },
            { id: 'a73', name: 'Sandra Dewi' },
            { id: 'a74', name: 'Tara Basro' },
            { id: 'a75', name: 'Uut Permatasari' },
            { id: 'a76', name: 'Vicky Prasetyo' },
            { id: 'a77', name: 'Wulan Guritno' },
            { id: 'a78', name: 'Yayan Ruhian' },
            { id: 'a79', name: 'Zaskia Adya Mecca' },
            { id: 'a80', name: 'Abimana Aryasatya' },
            { id: 'a81', name: 'Bunga Citra Lestari' },
            { id: 'a82', name: 'Chelsea Islan' },
            { id: 'a83', name: 'Deddy Corbuzier' },
            { id: 'a84', name: 'Ernest Prakasa' },
            { id: 'a85', name: 'Gading Marten' },
            { id: 'a86', name: 'Hannah Al Rashid' },
            { id: 'a87', name: 'Iko Uwais' },
            { id: 'a88', name: 'Jessica Mila' },
            { id: 'a89', name: 'Kevin Julio' },
            { id: 'a90', name: 'Laura Basuki' },
            { id: 'a91', name: 'Morgan Oey' },
            { id: 'a92', name: 'Nadya Hutagalung' },
            { id: 'a93', name: 'Olla Ramlan' },
            { id: 'a94', name: 'Putri Marino' },
            { id: 'a95', name: 'Reza Rahadian' },
            { id: 'a96', name: 'Sherina Munaf' },
            { id: 'a97', name: 'Tora Sudiro' },
            { id: 'a98', name: 'Vino G. Bastian' },
            { id: 'a99', name: 'Yuki Kato' },
            { id: 'a100', name: 'Zayn Malik' }
        ];
        // const MOCK_BOOKS = [
        //     { id: 'b1', authorId: 'a1', name: 'Laskar Pelangi', category: 'Fiksi', ratings: [{ userId: 'u1', value: 9 }, { userId: 'u2', value: 8 }, { userId: 'u3', value: 10 }, { userId: 'u4', value: 7 }, { userId: 'u5', value: 9 }, { userId: 'u6', value: 6 }] },
        //     { id: 'b2', authorId: 'a2', name: 'Hafalan Shalat Delisa', category: 'Religi', ratings: [{ userId: 'u1', value: 10 }, { userId: 'u2', value: 9 }, { userId: 'u3', value: 9 }, { userId: 'u4', value: 10 }] },
        //     { id: 'b3', authorId: 'a3', name: 'Bumi Manusia', category: 'Sejarah', ratings: [{ userId: 'u1', value: 8 }, { userId: 'u2', value: 8 }, { userId: 'u3', value: 9 }, { userId: 'u5', value: 9 }] },
        //     { id: 'b4', authorId: 'a1', name: 'Sang Pemimpi', category: 'Fiksi', ratings: [{ userId: 'u1', value: 7 }, { userId: 'u2', value: 6 }, { userId: 'u3', value: 8 }, { userId: 'u6', value: 5 }] },
        //     { id: 'b5', authorId: 'a2', name: 'Pulang', category: 'Fiksi', ratings: [{ userId: 'u1', value: 9 }, { userId: 'u2', value: 8 }, { userId: 'u3', value: 7 }, { userId: 'u4', value: 9 }, { userId: 'u5', value: 8 }, { userId: 'u6', value: 10 }, { userId: 'u7', value: 7 }] },
        //     { id: 'b6', authorId: 'a4', name: 'Harry Potter and the Sorcerer\'s Stone', category: 'Fantasi', ratings: [{ userId: 'u1', value: 10 }, { userId: 'u2', value: 10 }, { userId: 'u3', value: 10 }, { userId: 'u4', value: 10 }, { userId: 'u5', value: 9 }, { userId: 'u6', value: 9 }, { userId: 'u7', value: 9 }, { userId: 'u8', value: 8 }] },
        //     { id: 'b7', authorId: 'a4', name: 'Fantastic Beasts', category: 'Fantasi', ratings: [{ userId: 'u1', value: 7 }, { userId: 'u2', value: 8 }] },
        //     { id: 'b8', authorId: 'a3', name: 'Jejak Langkah', category: 'Sejarah', ratings: [{ userId: 'u1', value: 7 }] },
        //     { id: 'b9', authorId: 'a2', name: 'Bidadari-Bidadari Surga', category: 'Fiksi', ratings: [{ userId: 'u1', value: 6 }, { userId: 'u2', value: 7 }] },
        //     { id: 'b10', authorId: 'a1', name: 'Ayah', category: 'Fiksi', ratings: [{ userId: 'u1', value: 9 }, { userId: 'u2', value: 8 }, { userId: 'u3', value: 9 }, { userId: 'u4', value: 8 }, { userId: 'u5', value: 7 }, { userId: 'u6', value: 9 }, { userId: 'u7', value: 8 }, { userId: 'u8', value: 10 }, { userId: 'u9', value: 9 }] },
        //     { id: 'b11', authorId: 'a2', name: 'Rembulan Tenggelam di Wajahmu', category: 'Fiksi', ratings: [{ userId: 'u1', value: 8 }] },
        //     { id: 'b12', authorId: 'a4', name: 'The Casual Vacancy', category: 'Drama', ratings: [{ userId: 'u1', value: 5 }, { userId: 'u2', value: 6 }] },
        // ];

        const MOCK_BOOKS = Array.from({ length: 100 }, (_, i) => {
            const id = `b${i + 1}`;
            const authorId = `a${i + 1}`;
            const bookNames = [
                "Laskar Pelangi", "Hafalan Shalat Delisa", "Bumi Manusia", "Sang Pemimpi",
                "Pulang", "Harry Potter and the Sorcerer's Stone", "Fantastic Beasts",
                "Jejak Langkah", "Bidadari-Bidadari Surga", "Ayah", "Rembulan Tenggelam di Wajahmu",
                "The Casual Vacancy", "Hujan", "Perahu Kertas", "5 cm", "Cinta Brontosaurus",
                "Assalamualaikum Beijing", "Negeri 5 Menara", "Anak Semua Bangsa", "Doa yang Hilang",
                "Seribu Tahun Cahaya", "Dilan 1990", "Hujan Bulan Juni", "Saman",
                "Aroma Karsa", "Sepotong Senja untuk Pacarku", "Tentang Kamu", "Supernova",
                "Matahari", "Lelaki Harimau", "Cantik Itu Luka", "Manjali dan Cakrabirawa",
                "Sabtu Bersama Bapak", "99 Cahaya di Langit Eropa", "Rectoverso",
                "Koala Kumal", "Marmut Merah Jambu", "Surat Kecil untuk Tuhan",
                "Cinta di Ujung Sajadah", "Rindu", "Ayat-Ayat Cinta", "Ketika Cinta Bertasbih",
                "Dilan 1991", "Cinta Laki-Laki Biasa", "Milea", "The Imitation Game",
                "The Great Adventure", "Selamat Tinggal", "Mantra Mantra Cinta",
                "Hati yang Kau Sakiti", "Luka di Balik Senyum", "Buku Tanpa Nama",
                "Malam Tanpa Bintang", "Pelangi di Matamu", "Rahasia Senja",
                "Bayangan Pagi", "Langit Tak Lagi Biru", "Kisah di Balik Doa",
                "Perjalanan Hati", "Kenangan yang Hilang", "Titik Balik",
                "Sang Pencerah", "Bunga di Tengah Hujan", "Senja di Cakrawala",
                "Cahaya di Ujung Jalan", "Rahasia Alam", "Kisah Tanpa Akhir",
                "Dunia di Balik Cermin", "Langkah Kecil", "Sebuah Harapan",
                "Nada dan Cinta", "Bayangan Masa Lalu", "Melodi Senja",
                "Bintang di Langit Timur", "Langit dan Bumi", "Taman Rahasia",
                "Jejak Kenangan", "Titik Cahaya", "Harapan di Balik Doa",
                "Langkah Menuju Surga", "Bayangan Senyum", "Mimpi di Balik Tirai",
                "Rahasia Waktu", "Kisah Dua Dunia", "Langit dan Awan",
                "Bayangan Hati", "Sisi Gelap Cinta", "Pelangi Setelah Hujan",
                "Hujan di Bulan Juni", "Langit yang Sama", "Sebuah Nama",
                "Cerita Tanpa Akhir", "Jejak Rasa", "Rahasia Luka", "Bayangan Senja",
                "Cinta yang Hilang", "Langkah Terakhir", "Pelangi Jiwa",
                "Hati yang Tersisa", "Doa yang Tak Tersampaikan", "Langit Baru",
                "Senja di Ujung Negeri", "Rahasia di Balik Waktu"
            ];

            const categories = ["Fiksi", "Non-Fiksi", "Sejarah", "Religi", "Fantasi", "Drama"];
            const randomCategory = categories[Math.floor(Math.random() * categories.length)];

            const randomRatings = Array.from({ length: Math.floor(Math.random() * 6) + 3 }, (_, j) => ({
                userId: `u${j + 1}`,
                value: Math.floor(Math.random() * 10) + 1
            }));

            return {
                id,
                authorId,
                name: bookNames[i] || `Buku Tanpa Judul ${i + 1}`,
                category: randomCategory,
                ratings: randomRatings
            };
        });


        // --- Firebase Initialization and Data Listener ---
        const initializeFirebase = async () => {
            // ** PERBAIKAN: Cek apakah konfigurasi default sedang digunakan (artinya config asli hilang) **
            const isConfigMissing = firebaseConfig === defaultFirebaseConfig;

            if (isConfigMissing) {
                console.error("Firebase config is missing, using default fallback.");
                document.getElementById('auth-status').textContent = 'Autentikasi GAGAL: Config hilang.';
                window.firebaseReady = true;
                window.isAuthReady = true;
                window.userId = 'static-user-' + Math.random().toString(36).substring(2, 9); // Generate a temporary ID
                window.data.authors = MOCK_AUTHORS;
                window.data.books = calculateBookStats(MOCK_BOOKS.map(book => {
                    // Attach author name for static data consistency
                    const author = window.data.authors.find(a => a.id === book.authorId);
                    return {
                        ...book,
                        authorName: author ? author.name : 'Penulis Tidak Dikenal',
                        ratings: Array.isArray(book.ratings) ? book.ratings : []
                    };
                }));
                changePage('books');
                return; // Stop Firebase initialization
            }

            try {
                const app = initializeApp(firebaseConfig);
                window.db = getFirestore(app);
                window.auth = getAuth(app);

                // Start authentication attempt
                if (initialAuthToken) {
                    await signInWithCustomToken(window.auth, initialAuthToken);
                } else {
                    await signInAnonymously(window.auth);
                }

                // Listener for Auth state changes
                onAuthStateChanged(window.auth, (user) => {
                    if (user) {
                        window.userId = user.uid;
                        document.getElementById('auth-status').textContent = `User ID (Publik): ${window.userId}`;
                        console.log("Authentication successful, UID:", window.userId);

                        // Set ready flag and trigger data load
                        window.isAuthReady = true; // Mark Auth as ready
                        setupDataListeners();
                    } else {
                        // User signed out or sign-in failed
                        window.isAuthReady = true; // Still mark Auth as ready (as anonymous)
                        // ** PERBAIKAN: Gunakan ID anonim jika gagal/keluar, agar Input Rating bisa diaktifkan **
                        window.userId = window.auth.currentUser ? window.auth.currentUser.uid : 'anon-' + crypto.randomUUID();
                        document.getElementById('auth-status').textContent = `User ID (Anonim/Gagal): ${window.userId}`;
                        console.log("User signed out or failed to sign in. Using fallback ID.");
                        setupDataListeners(); // Still load data, but userId will be generated/anonymous
                    }
                    // Re-render current page to update buttons/UI after auth state changes
                    renderCurrentPage();
                });

                // Ensure initial data exists in Firestore (Run once only)
                await ensureInitialData();

            } catch (error) {
                console.error("Error during Firebase initialization or sign-in:", error);
                document.getElementById('auth-status').textContent = 'Autentikasi GAGAL: Cek konsol.';
                window.showModal("Kesalahan Fatal", "Gagal memuat Firebase. Cek koneksi atau konfigurasi.");
                window.firebaseReady = true;
                window.isAuthReady = true;
                changePage('books');
            }
        };

        const ensureInitialData = async () => {
            if (!window.db) return; // Prevent running if db is not initialized

            const authorColRef = collection(window.db, getPublicCollectionPath('authors'));
            const bookColRef = collection(window.db, getPublicCollectionPath('books'));

            const authorDocs = await getDocs(authorColRef);
            if (authorDocs.empty) {
                console.log("Initializing mock authors...");
                for (const author of MOCK_AUTHORS) {
                    await setDoc(doc(authorColRef, author.id), author);
                }
            }

            const bookDocs = await getDocs(bookColRef);
            if (bookDocs.empty) {
                console.log("Initializing mock books...");
                for (const book of MOCK_BOOKS) {
                    // Set document data. Ensure 'ratings' field exists as an array.
                    await setDoc(doc(bookColRef, book.id), { ...book, ratings: book.ratings || [] });
                }
            }
        };

        const setupDataListeners = () => {
            if (!window.db) return;

            // Only proceed if Auth is ready, even if userId is null (anonymous state)
            if (!window.isAuthReady) return;

            const authorColRef = collection(window.db, getPublicCollectionPath('authors'));
            const bookColRef = collection(window.db, getPublicCollectionPath('books'));

            // Author listener
            onSnapshot(authorColRef, (snapshot) => {
                window.data.authors = snapshot.docs.map(doc => ({ id: doc.id, ...doc.data() }));
                console.log("Authors data updated.");
                window.firebaseReady = true;
                renderCurrentPage();
            }, (error) => {
                console.error("Error fetching authors:", error);
            });

            // Book listener
            onSnapshot(bookColRef, (snapshot) => {
                // Map books and attach author names for easier processing
                window.data.books = snapshot.docs.map(doc => {
                    const bookData = doc.data();
                    // Find author name, fallback if not found
                    const author = window.data.authors.find(a => a.id === bookData.authorId);
                    return {
                        id: doc.id,
                        ...bookData,
                        authorName: author ? author.name : 'Penulis Tidak Dikenal',
                        // Ensure ratings is an array even if missing in Firestore
                        ratings: Array.isArray(bookData.ratings) ? bookData.ratings : []
                    };
                });
                console.log("Books data updated.");
                window.firebaseReady = true;
                renderCurrentPage();
            }, (error) => {
                console.error("Error fetching books:", error);
            });
        };

        // --- Core Application Logic (Outside Firebase Scope) ---

        window.currentPage = 'books';
        window.filters = {
            listShown: 10,
            searchQuery: ''
        };

        window.changePage = (page) => {
            window.currentPage = page;
            document.querySelectorAll('.tab-button').forEach(btn => btn.classList.remove('active'));
            document.getElementById(`nav-${page}`).classList.add('active');
            renderCurrentPage();
        };

        const calculateBookStats = (books) => {
            return books.map(book => {
                const totalRating = book.ratings.reduce((sum, r) => sum + r.value, 0);
                const voterCount = book.ratings.length;
                const avgRating = voterCount > 0 ? (totalRating / voterCount) : 0;
                return {
                    ...book,
                    avgRating: parseFloat(avgRating.toFixed(2)),
                    voterCount: voterCount
                };
            }).sort((a, b) => b.avgRating - a.avgRating); // Initial sort by avg rating descending
        };

        const calculateAuthorStats = (books) => {
            // ** PERBAIKAN: Pastikan menggunakan versi books yang sudah terproses dengan nama penulis **
            const processedBooks = calculateBookStats(books);

            const authorVotes = {}; // { authorId: { name: '...', voters: Set } }

            processedBooks.forEach(book => {
                book.ratings.forEach(rating => {
                    // Cek kriteria: rating lebih besar dari 5
                    if (rating.value > 5) {
                        const authorId = book.authorId;
                        if (!authorVotes[authorId]) {
                            // Gunakan authorName yang sudah disiapkan di listener/fallback
                            authorVotes[authorId] = {
                                name: book.authorName,
                                voters: new Set() // Use a set to count unique users
                            };
                        }
                        authorVotes[authorId].voters.add(rating.userId);
                    }
                });
            });

            return Object.keys(authorVotes)
                .map(authorId => ({
                    authorId,
                    authorName: authorVotes[authorId].name,
                    voterCount: authorVotes[authorId].voters.size
                }))
                .sort((a, b) => b.voterCount - a.voterCount) // Sort by voter count descending
                .slice(0, 10); // Top 10 only
        };

        // --- View 1: List of Books with Filter ---
        const renderBooksList = () => {
            const container = document.getElementById('content-area');
            const { listShown, searchQuery } = window.filters;

            if (!window.firebaseReady || window.data.books.length === 0) {
                // ** PERBAIKAN: Tampilkan pesan spesifik saat config hilang **
                const isConfigMissing = firebaseConfig === defaultFirebaseConfig;
                container.innerHTML = `<div class="text-center py-10 text-gray-500">${isConfigMissing ? 'Memuat data statis...' : 'Memuat data atau menunggu autentikasi...'}</div>`;

                // Jika config hilang, pastikan data statis sudah dihitung dan tampilkan
                if (isConfigMissing) {
                    window.data.books = calculateBookStats(MOCK_BOOKS.map(book => {
                        const author = window.data.authors.find(a => a.id === book.authorId);
                        return {
                            ...book,
                            authorName: author ? author.name : 'Penulis Tidak Dikenal',
                            ratings: Array.isArray(book.ratings) ? book.ratings : []
                        };
                    }));
                } else {
                    return;
                }
            }

            let processedBooks = calculateBookStats(window.data.books);

            // 1. Apply Search Filter
            const lowerCaseQuery = searchQuery.toLowerCase();
            if (lowerCaseQuery) {
                processedBooks = processedBooks.filter(book =>
                    book.name.toLowerCase().includes(lowerCaseQuery) ||
                    book.authorName.toLowerCase().includes(lowerCaseQuery)
                );
            }

            // 2. Apply List Shown Filter (Truncate)
            const listToDisplay = processedBooks.slice(0, listShown);

            const optionsHtml = Array.from({ length: 10 }, (_, i) => (i + 1) * 10)
                .map(val => `<option value="${val}" ${val === listShown ? 'selected' : ''}>${val}</option>`)
                .join('');

            container.innerHTML = `
                <h2 class="text-2xl font-semibold text-gray-800 mb-4">Daftar Buku dengan Filter</h2>
                <div class="flex flex-col md:flex-row gap-4 mb-6 bg-gray-50 p-4 rounded-lg shadow-inner">
                    <!-- Filter List Shown -->
                    <div class="flex-1">
                        <label for="list-shown" class="block text-sm font-medium text-gray-700 mb-1">List Shown:</label>
                        <select id="list-shown" onchange="updateFilter('listShown', this.value)" class="w-full border-gray-300 rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500 p-2">
                            ${optionsHtml}
                        </select>
                    </div>
                    <!-- Search Filter -->
                    <div class="flex-1 md:flex-3">
                        <label for="search-query" class="block text-sm font-medium text-gray-700 mb-1">Search (Nama Buku/Penulis):</label>
                        <input type="text" id="search-query" oninput="updateFilter('searchQuery', this.value)" value="${searchQuery}" placeholder="Cari buku atau penulis..." class="w-full border-gray-300 rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500 p-2">
                    </div>
                </div>

                <div class="overflow-x-auto rounded-lg shadow-lg">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-blue-600 text-white">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider rounded-tl-lg w-12">No</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Book Name</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Category Name</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Author Name</th>
                                <th class="px-4 py-3 text-center text-xs font-medium uppercase tracking-wider">Average Rating</th>
                                <th class="px-4 py-3 text-center text-xs font-medium uppercase tracking-wider rounded-tr-lg">Voter</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            ${listToDisplay.map((book, index) => `
                                <tr class="${index % 2 === 0 ? 'bg-gray-50' : 'bg-white'} hover:bg-blue-50 transition duration-150">
                                    <td class="px-4 py-3 whitespace-nowrap text-sm font-medium text-gray-900">${index + 1}</td>
                                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-800 font-semibold">${book.name}</td>
                                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-600">${book.category}</td>
                                    <td class="px-4 py-3 whitespace-nowrap text-sm text-blue-600">${book.authorName}</td>
                                    <td class="px-4 py-3 whitespace-nowrap text-sm text-center font-bold text-green-600">${book.avgRating.toFixed(2)} / 10</td>
                                    <td class="px-4 py-3 whitespace-nowrap text-sm text-center text-gray-700">${book.voterCount}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
                ${processedBooks.length === 0 ? `<p class="text-center py-8 text-gray-500">Tidak ada buku yang cocok dengan kriteria pencarian.</p>` : ''}
            `;
        };

        window.updateFilter = (key, value) => {
            if (key === 'listShown') {
                window.filters[key] = parseInt(value, 10);
            } else {
                window.filters[key] = value;
            }
            renderBooksList();
        };


        // --- View 2: Top 10 Most Famous Author ---
        const renderAuthorsList = () => {
            const container = document.getElementById('content-area');

            if (!window.firebaseReady || window.data.books.length === 0) {
                // ** PERBAIKAN: Tampilkan pesan spesifik saat config hilang **
                const isConfigMissing = firebaseConfig === defaultFirebaseConfig;
                container.innerHTML = `<div class="text-center py-10 text-gray-500">${isConfigMissing ? 'Memuat data statis...' : 'Memuat data atau menunggu autentikasi...'}</div>`;
                return;
            }

            const topAuthors = calculateAuthorStats(window.data.books);

            container.innerHTML = `
                <h2 class="text-2xl font-semibold text-gray-800 mb-6">Top 10 Penulis Paling Terkenal</h2>
                <p class="text-gray-600 mb-6">Diurutkan berdasarkan jumlah voter unik yang memberikan rating lebih dari 5.</p>
                
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    ${topAuthors.map((author, index) => `
                        <div class="flex items-center bg-white p-5 rounded-xl shadow-md border-t-4 ${index < 3 ? 'border-yellow-500' : 'border-blue-300'} hover:shadow-lg transition">
                            <div class="text-3xl font-bold ${index === 0 ? 'text-yellow-500' : index === 1 ? 'text-gray-400' : index === 2 ? 'text-amber-700' : 'text-blue-600'} mr-4 w-12 text-center">
                                ${index + 1}.
                            </div>
                            <div class="flex-grow">
                                <p class="text-lg font-bold text-gray-900">${author.authorName}</p>
                            </div>
                            <div class="flex items-center bg-blue-100 text-blue-800 text-sm font-semibold px-3 py-1 rounded-full">
                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                                ${author.voterCount} Voters
                            </div>
                        </div>
                    `).join('')}
                </div>
                ${topAuthors.length === 0 ? `<p class="text-center py-8 text-gray-500">Belum ada data voter yang memenuhi kriteria (rating > 5).</p>` : ''}
            `;
        };

        // --- View 3: Input Rating ---
        const renderInputRating = () => {
            const container = document.getElementById('content-area');

            if (!window.firebaseReady || window.data.authors.length === 0) {
                // ** PERBAIKAN: Tampilkan pesan spesifik saat config hilang **
                const isConfigMissing = firebaseConfig === defaultFirebaseConfig;
                container.innerHTML = `<div class="text-center py-10 text-gray-500">${isConfigMissing ? 'Memuat data statis...' : 'Memuat data atau menunggu autentikasi...'}</div>`;
                return;
            }

            // ** PERBAIKAN: Tombol aktif selama isAuthReady TRUE dan userId ADA (termasuk ID anonim/default) **
            const isSubmitEnabled = window.isAuthReady && window.userId && firebaseConfig !== defaultFirebaseConfig;
            const buttonClass = isSubmitEnabled ? 'bg-green-600 hover:bg-green-700' : 'bg-gray-400 cursor-not-allowed';
            const buttonText = isSubmitEnabled ? 'Submit Rating' : (firebaseConfig === defaultFirebaseConfig ? 'Database Tidak Tersedia' : 'Menunggu Otentikasi...');

            container.innerHTML = `
                <h2 class="text-2xl font-semibold text-gray-800 mb-6">Input Rating Buku</h2>
                <form id="rating-form" class="space-y-6 bg-gray-50 p-6 rounded-xl shadow-lg">
                    <!-- Input Author -->
                    <div>
                        <label for="input-author" class="block text-sm font-medium text-gray-700 mb-1">Book Author:</label>
                        <select id="input-author" onchange="updateBookDropdown()" class="w-full border-gray-300 rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500 p-3 bg-white">
                            <option value="">-- Pilih Penulis --</option>
                            ${window.data.authors.map(a => `<option value="${a.id}">${a.name}</option>`).join('')}
                        </select>
                    </div>

                    <!-- Input Book Name (Dependent) -->
                    <div>
                        <label for="input-book" class="block text-sm font-medium text-gray-700 mb-1">Book Name:</label>
                        <select id="input-book" disabled class="w-full border-gray-300 rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500 p-3 bg-gray-200">
                            <option value="">-- Pilih Penulis terlebih dahulu --</option>
                        </select>
                    </div>

                    <!-- Input Rating -->
                    <div>
                        <label for="input-rating" class="block text-sm font-medium text-gray-700 mb-1">Rating (1-10):</label>
                        <select id="input-rating" class="w-full border-gray-300 rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500 p-3 bg-white">
                            ${Array.from({ length: 10 }, (_, i) => `<option value="${i + 1}">${i + 1}</option>`).join('')}
                        </select>
                    </div>

                    <button type="submit" ${!isSubmitEnabled ? 'disabled' : ''} 
                            class="w-full text-white font-semibold py-3 rounded-lg transition duration-150 shadow-md ${buttonClass}" 
                            id="submit-rating-btn">
                        ${buttonText}
                    </button>
                    ${!isSubmitEnabled ? `<p class="text-sm text-red-500 text-center">${firebaseConfig === defaultFirebaseConfig ? 'Tidak dapat menyimpan rating karena koneksi database tidak tersedia.' : 'Tombol dinonaktifkan hingga otentikasi selesai.'}</p>` : ''}
                </form>
            `;

            document.getElementById('rating-form').addEventListener('submit', handleRatingSubmit);
        };

        window.updateBookDropdown = () => {
            const authorId = document.getElementById('input-author').value;
            const bookDropdown = document.getElementById('input-book');

            bookDropdown.innerHTML = '';

            if (!authorId) {
                bookDropdown.innerHTML = '<option value="">-- Pilih Penulis terlebih dahulu --</option>';
                bookDropdown.disabled = true;
                bookDropdown.classList.replace('bg-white', 'bg-gray-200');
                return;
            }

            const filteredBooks = window.data.books.filter(book => book.authorId === authorId);

            if (filteredBooks.length === 0) {
                bookDropdown.innerHTML = '<option value="">-- Penulis ini belum memiliki buku terdaftar --</option>';
                bookDropdown.disabled = true;
                bookDropdown.classList.replace('bg-white', 'bg-gray-200');
                return;
            }

            let optionsHtml = '<option value="">-- Pilih Buku --</option>';
            optionsHtml += filteredBooks.map(b => `<option value="${b.id}">${b.name}</option>`).join('');

            bookDropdown.innerHTML = optionsHtml;
            bookDropdown.disabled = false;
            bookDropdown.classList.replace('bg-gray-200', 'bg-white');
        };

        const handleRatingSubmit = async (event) => {
            event.preventDefault();
            const btn = document.getElementById('submit-rating-btn');

            // Re-check authentication status and config availability
            if (firebaseConfig === defaultFirebaseConfig) {
                window.showModal("Kesalahan Database", "Database tidak terhubung. Tidak dapat menyimpan rating.");
                return;
            }
            if (!window.isAuthReady || !window.userId) {
                window.showModal("Validasi Input", "Anda belum terautentikasi. Mohon pastikan 'User ID' muncul di header di atas, atau coba muat ulang halaman.");
                return; // Stop execution if not authenticated
            }

            btn.disabled = true;
            btn.textContent = 'Menyimpan...';

            const authorId = document.getElementById('input-author').value;
            const bookId = document.getElementById('input-book').value;
            const ratingValue = parseInt(document.getElementById('input-rating').value, 10);
            const userId = window.userId;

            // --- VALIDASI YANG DIPERBARUI UNTUK PESAN KESALAHAN SPESIFIK ---
            let validationMessage = "";
            if (!authorId) {
                validationMessage = "Mohon pilih Penulis Buku dari dropdown.";
            } else if (!bookId) {
                validationMessage = "Mohon pilih Nama Buku dari dropdown.";
            } else if (!ratingValue || ratingValue < 1 || ratingValue > 10) {
                validationMessage = "Mohon pilih Rating yang valid (1 sampai 10).";
            }

            if (validationMessage) {
                window.showModal("Validasi Input", validationMessage);
                btn.disabled = false;
                btn.textContent = 'Submit Rating';
                return;
            }
            // --- AKHIR VALIDASI YANG DIPERBARUI ---


            const bookDocRef = doc(window.db, getPublicCollectionPath('books'), bookId);

            try {
                await runTransaction(window.db, async (transaction) => {
                    const bookDoc = await transaction.get(bookDocRef);
                    if (!bookDoc.exists()) {
                        throw new Error("Dokumen buku tidak ditemukan!");
                    }

                    const bookData = bookDoc.data();
                    // Ensure ratings is an array before processing
                    let ratings = Array.isArray(bookData.ratings) ? bookData.ratings : [];

                    // Check if user already rated this book
                    const existingRatingIndex = ratings.findIndex(r => r.userId === userId);

                    const newRating = { userId, value: ratingValue, timestamp: new Date().getTime() };

                    if (existingRatingIndex !== -1) {
                        // Update existing rating
                        ratings[existingRatingIndex] = newRating;
                    } else {
                        // Add new rating
                        ratings.push(newRating);
                    }

                    transaction.update(bookDocRef, { ratings: ratings });
                });

                window.showModal("Berhasil!", "Rating berhasil disimpan. Anda akan diarahkan ke Daftar Buku.");
                // Navigasi kembali ke halaman pertama setelah sukses (List of books)
                setTimeout(() => {
                    closeModal();
                    changePage('books');
                }, 1500);

            } catch (error) {
                console.error("Error during transaction or submission:", error);
                window.showModal("Kesalahan", `Gagal menyimpan rating: ${error.message || error.toString()}`);
            } finally {
                btn.disabled = false;
                btn.textContent = 'Submit Rating';
            }
        };


        // --- Main Renderer ---
        const renderCurrentPage = () => {
            // ** PERBAIKAN: Gunakan isAuthReady sebagai penanda kesiapan UI utama **
            if (!window.firebaseReady && !window.isAuthReady) {
                document.getElementById('content-area').innerHTML = `<div class="text-center py-10 text-gray-500">Aplikasi sedang disiapkan...</div>`;
                return;
            }
            switch (window.currentPage) {
                case 'books':
                    renderBooksList();
                    break;
                case 'authors':
                    renderAuthorsList();
                    break;
                case 'input':
                    renderInputRating();
                    // Initial update for book dropdown (should be empty initially)
                    setTimeout(updateBookDropdown, 0);
                    break;
                default:
                    renderBooksList();
            }
        };

        // Initialize on window load
        window.onload = initializeFirebase;
    </script>
</body>

</html>