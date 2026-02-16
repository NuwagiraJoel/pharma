<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Installing - Pharmacy Management Software</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl w-full space-y-8">
            <!-- Header with Logo -->
            <div class="text-center">
                <!-- Logo -->
                <div class="flex justify-center mb-4">
                    <div class="flex items-center space-x-3">
                        <div class="h-14 w-14 bg-gradient-to-br from-yellow-400 to-yellow-500 rounded-xl flex items-center justify-center shadow-lg">
                            <svg class="w-8 h-8 text-gray-900" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                            </svg>
                        </div>
                        <div class="text-left">
                            <h1 class="text-3xl font-bold text-gray-900">Installing...</h1>
                            <p class="text-gray-600">Please wait while we set up your system</p>
                            @if(isset($environment))
                            <p class="text-xs text-gray-500 mt-1">Environment: <span class="font-medium uppercase">{{ $environment }}</span></p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Progress -->
            <div class="bg-white shadow rounded-lg p-6">
                @if(isset($pendingEnv) && $pendingEnv)
                <div class="mb-4 bg-yellow-50 border border-yellow-200 rounded-lg p-3">
                    <p class="text-sm text-yellow-800">
                        Pending .env updates detected. If installation stalls, fix .env permissions and use
                        <span class="font-medium">/install/diagnostics</span> to apply pending settings.
                    </p>
                </div>
                @endif
                <div id="progressContainer" class="space-y-4">
                    <!-- Progress items will be added here dynamically -->
                </div>

                <div class="mt-6">
                    <div class="bg-gray-200 rounded-full h-2 mb-4">
                        <div id="progressBar" class="bg-blue-600 h-2 rounded-full transition-all duration-500" style="width: 0%"></div>
                    </div>
                    <p id="currentStep" class="text-sm text-gray-600 text-center">Initializing...</p>
                </div>

                <div id="errorContainer" class="hidden mt-4 bg-red-50 border border-red-200 rounded-lg p-4">
                    <p class="text-sm text-red-800 font-medium">Installation Error</p>
                    <p id="errorMessage" class="text-sm text-red-600 mt-2"></p>
                    <button onclick="location.reload()" class="mt-4 px-4 py-2 bg-red-600 text-white rounded-lg text-sm hover:bg-red-700">
                        Try Again
                    </button>
                </div>
            </div>

            <!-- Footer -->
            <div class="text-center space-y-2">
                <div class="flex items-center justify-center gap-3 flex-wrap">
                    <a href="https://codecanyon.net/user/ayaantec" target="_blank" class="inline-block">
                        <img src="https://img.shields.io/badge/CodeCanyon-Profile-red?style=for-the-badge&logo=codecanyon" alt="CodeCanyon Profile" class="h-6">
                    </a>
                    <span class="text-sm text-gray-500">|</span>
                    <span class="text-sm text-gray-500">v2.0.0</span>
                    <span class="text-sm text-gray-500">|</span>
                    <span class="text-sm text-gray-500">
                        Developed by <a href="https://codecanyon.net/user/ayaantec" target="_blank" class="text-blue-600 hover:underline font-medium">Masud Hossen</a>
                    </span>
                </div>
                <p class="text-xs text-gray-400">© {{ date('Y') }} Pharmacy Management Software. All rights reserved.</p>
            </div>
        </div>
    </div>

    <script>
        // Steps will be dynamically added as they execute
        const allSteps = {
            preflight: { id: 'preflight', name: 'Running preflight checks', icon: '🔍' },
            check_permissions: { id: 'check_permissions', name: 'Checking file permissions', icon: '🔒' },
            update_env: { id: 'update_env', name: 'Updating environment file', icon: '⚙️' },
            test_db: { id: 'test_db', name: 'Testing database connection', icon: '🔌' },
            install_dependencies: { id: 'install_dependencies', name: 'Installing Composer dependencies', icon: '📦' },
            build_assets: { id: 'build_assets', name: 'Building frontend assets', icon: '🎨' },
            run_migrations: { id: 'run_migrations', name: 'Running database migrations', icon: '🗄️' },
            verify_license: { id: 'verify_license', name: 'Verifying license', icon: '🔐' },
            create_sessions_table: { id: 'create_sessions_table', name: 'Creating sessions table', icon: '🧾' },
            switch_session_driver: { id: 'switch_session_driver', name: 'Switching session driver', icon: '🔁' },
            enable_modules: { id: 'enable_modules', name: 'Enabling required modules', icon: '🧩' },
            seed_database: { id: 'seed_database', name: 'Seeding database', icon: '🌱' },
            validate_menus: { id: 'validate_menus', name: 'Validating menus', icon: '🧭' },
            post_install: { id: 'post_install', name: 'Applying production optimizations', icon: '🚀' },
            complete: { id: 'complete', name: 'Finalizing installation', icon: '✅' },
        };

        const executedSteps = [];
        let currentStepIndex = 0;

        function addStep(stepId) {
            if (!allSteps[stepId]) return;
            if (executedSteps.find(s => s.id === stepId)) return; // Already added
            
            const step = allSteps[stepId];
            executedSteps.push(step);
            
            const container = document.getElementById('progressContainer');
            const stepEl = document.createElement('div');
            stepEl.id = `step-${step.id}`;
            stepEl.className = 'flex items-center p-3 rounded-lg bg-gray-50';
            stepEl.innerHTML = `
                <span class="text-2xl mr-3">${step.icon}</span>
                <span class="flex-1 font-medium text-gray-700">${step.name}</span>
                <span class="step-status text-sm text-gray-500">Waiting...</span>
            `;
            container.appendChild(stepEl);
        }

        function renderSteps() {
            // Start with preflight
            addStep('preflight');
        }

        function updateStepStatus(stepId, status, message = '') {
            // Add step if it doesn't exist yet
            if (!document.getElementById(`step-${stepId}`)) {
                addStep(stepId);
            }
            
            const stepEl = document.getElementById(`step-${stepId}`);
            if (!stepEl) return;
            
            const statusEl = stepEl.querySelector('.step-status');
            
            stepEl.classList.remove('bg-gray-50', 'bg-blue-50', 'bg-green-50', 'bg-red-50', 'bg-yellow-50');
            
            switch(status) {
                case 'processing':
                    stepEl.classList.add('bg-blue-50');
                    statusEl.textContent = 'Processing...';
                    statusEl.className = 'step-status text-sm text-blue-600';
                    break;
                case 'success':
                    stepEl.classList.add('bg-green-50');
                    statusEl.textContent = '✓ Completed';
                    statusEl.className = 'step-status text-sm text-green-600';
                    break;
                case 'skipped':
                    stepEl.classList.add('bg-yellow-50');
                    statusEl.textContent = '⊘ Skipped';
                    statusEl.className = 'step-status text-sm text-yellow-600';
                    break;
                case 'error':
                    stepEl.classList.add('bg-red-50');
                    statusEl.textContent = '✗ Failed';
                    statusEl.className = 'step-status text-sm text-red-600';
                    break;
            }
        }

        function updateProgress(percent) {
            document.getElementById('progressBar').style.width = percent + '%';
        }

        function updateCurrentStep(message) {
            document.getElementById('currentStep').textContent = message;
        }

        async function executeStep(stepId) {
            const step = allSteps[stepId];
            if (!step) {
                console.error('Unknown step:', stepId);
                return;
            }

            // Add step to UI if not already added
            addStep(stepId);
            updateStepStatus(stepId, 'processing');
            updateCurrentStep(step.name + '...');

            try {
                const response = await fetch('{{ route("install.execute-step") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ step: stepId })
                });

                const contentType = response.headers.get('content-type') || '';
                let data = null;
                if (contentType.includes('application/json')) {
                    data = await response.json();
                } else {
                    const text = await response.text();
                    const snippet = text.replace(/\s+/g, ' ').slice(0, 200);
                    throw new Error(
                        'Server returned non-JSON response. ' +
                        (response.redirected ? 'Request was redirected. ' : '') +
                        (snippet ? ('Response: ' + snippet) : '')
                    );
                }

                if (data.success) {
                    if (data.skipped) {
                        updateStepStatus(stepId, 'skipped');
                    } else {
                        updateStepStatus(stepId, 'success');
                    }
                    
                    // Update progress based on executed steps
                    const totalSteps = executedSteps.length;
                    updateProgress((totalSteps / Math.max(totalSteps, 8)) * 100);
                    
                    if (data.next_step) {
                        currentStepIndex++;
                        setTimeout(() => executeStep(data.next_step), 500);
                    } else if (data.redirect) {
                        setTimeout(() => {
                            window.location.href = data.redirect;
                        }, 1000);
                    }
                } else {
                    updateStepStatus(stepId, 'error');
                    showError(data.message || 'An error occurred');
                }
            } catch (error) {
                updateStepStatus(stepId, 'error');
                showError('Network error: ' + error.message);
            }
        }

        function showError(message) {
            document.getElementById('errorContainer').classList.remove('hidden');
            document.getElementById('errorMessage').textContent = message;
        }

        // Start installation
        renderSteps();
        updateProgress(0);
        setTimeout(() => executeStep('preflight'), 500);
    </script>
</body>
</html>
