plugins {
    id("com.android.application")
    id("dev.flutter.flutter-gradle-plugin")
}

android {
    namespace = "in.absnet.absnet_customer"
    compileSdk = flutter.compileSdkVersion
    ndkVersion = flutter.ndkVersion

    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }

    defaultConfig {
        applicationId = "in.absnet.absnet_customer"
        minSdk = flutter.minSdkVersion
        targetSdk = flutter.targetSdkVersion
        versionCode = flutter.versionCode
        versionName = flutter.versionName
    }

    signingConfigs {
        create("release") {
            val ksPath = System.getenv("ABSNET_KEYSTORE_PATH")
            if (!ksPath.isNullOrBlank() && file(ksPath).exists()) {
                storeFile = file(ksPath)
                storeType = "PKCS12"
                storePassword = System.getenv("ABSNET_KEYSTORE_PASS") ?: "absnet2026"
                keyAlias = System.getenv("ABSNET_KEY_ALIAS") ?: "absnetrelease"
                keyPassword = System.getenv("ABSNET_KEYSTORE_PASS") ?: "absnet2026"
            }
        }
    }

    buildTypes {
        release {
            val releaseSign = signingConfigs.findByName("release")
            signingConfig = if (releaseSign?.storeFile != null) releaseSign else signingConfigs.getByName("debug")
        }
    }
}

kotlin {
    compilerOptions {
        jvmTarget = org.jetbrains.kotlin.gradle.dsl.JvmTarget.JVM_17
    }
}

flutter {
    source = "../.."
}
